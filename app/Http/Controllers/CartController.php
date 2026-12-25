<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductSku;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cartItems = $request->user()
            ->cartItems()
            ->with(['productSku.product.brand'])
            ->latest()
            ->get();

        $totalAmount = $cartItems->sum(function (CartItem $item): int {
            $product = $item->productSku?->product;
            if (! $product || ! $product->is_published) {
                return 0;
            }

            return $product->price * $item->quantity;
        });

        return view('cart.index', compact('cartItems', 'totalAmount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_sku_id' => ['required', 'integer', 'exists:product_skus,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $addToCart = fn (): ?string => DB::transaction(function () use ($request, $validated): ?string {
            $sku = ProductSku::with('product')
                ->whereKey($validated['product_sku_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $sku->product || ! $sku->product->is_published) {
                return 'この商品は現在購入できません。';
            }

            $cartItem = CartItem::where('user_id', $request->user()->id)
                ->where('product_sku_id', $sku->id)
                ->lockForUpdate()
                ->first();

            $newQuantity = ($cartItem?->quantity ?? 0) + (int) $validated['quantity'];
            if ($newQuantity > $sku->stock) {
                return "在庫が不足しています（残り{$sku->stock}点）。";
            }

            if ($cartItem !== null) {
                $cartItem->update(['quantity' => $newQuantity]);
            } else {
                CartItem::create([
                    'user_id' => $request->user()->id,
                    'product_sku_id' => $sku->id,
                    'quantity' => $newQuantity,
                ]);
            }

            return null;
        });

        try {
            $error = $addToCart();
        } catch (UniqueConstraintViolationException) {
            // 同時リクエストで先に行が作られた場合、1回だけ既存行への加算として再試行
            $error = $addToCart();
        }

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()->route('cart.index')->with('status', 'カートに商品を追加しました。');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        Gate::authorize('update', $cartItem);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cartItem->load('productSku.product');
        $sku = $cartItem->productSku;

        if (! $sku?->product?->is_published) {
            return back()->with('error', 'この商品は現在販売を終了しているため数量を変更できません。');
        }

        if ((int) $validated['quantity'] > $sku->stock) {
            return back()->with('error', "在庫が不足しています（残り{$sku->stock}点）。");
        }

        $cartItem->update(['quantity' => (int) $validated['quantity']]);

        return redirect()->route('cart.index')->with('status', '数量を更新しました。');
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        Gate::authorize('delete', $cartItem);
        $cartItem->delete();

        return redirect()->route('cart.index')->with('status', 'カートから商品を削除しました。');
    }
}
