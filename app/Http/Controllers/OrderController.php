<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Mail\OrderCompleted;
use App\Models\Order;
use App\Models\ProductSku;
use App\Services\StripeCheckoutService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with('items.brand')
            ->withSum('items as total_quantity', 'quantity')
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $cartItems = $request->user()
            ->cartItems()
            ->with(['productSku.product.brand'])
            ->latest()
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'カートに商品が入っていません。');
        }

        foreach ($cartItems as $item) {
            $sku = $item->productSku;
            $product = $sku?->product;

            if (! $product || ! $product->is_published) {
                return redirect()->route('cart.index')->with('error', '販売終了または削除された商品がカートに含まれています。削除してから再度お試しください。');
            }

            if ($item->quantity > $sku->stock) {
                return redirect()->route('cart.index')->with('error', "「{$product->name}（{$sku->color_name} / {$sku->size}）」の在庫が不足しています（残り{$sku->stock}点）。");
            }
        }

        $totalAmount = $cartItems->sum(
            fn ($item): int => $item->productSku->product->price * $item->quantity
        );

        return view('orders.create', compact('cartItems', 'totalAmount'));
    }

    public function store(Request $request, StripeCheckoutService $stripe): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_name' => ['required', 'string', 'max:100'],
            'shipping_postal_code' => ['required', 'string', 'max:8', 'regex:/^\d{3}-?\d{4}$/'],
            'shipping_address' => ['required', 'string', 'max:255'],
        ], [
            'shipping_postal_code.regex' => '郵便番号は「123-4567」または7桁の数字で入力してください。',
        ]);

        try {
            $order = DB::transaction(function () use ($request, $validated): Order {
                $user = $request->user();

                $cartItems = $user->cartItems()
                    ->orderBy('product_sku_id')
                    ->lockForUpdate()
                    ->get();

                if ($cartItems->isEmpty()) {
                    throw new DomainException('カートに商品が入っていません。');
                }

                $skuIds = $cartItems->pluck('product_sku_id')->unique()->sort()->values();
                $skus = ProductSku::with('product')
                    ->whereIn('id', $skuIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $totalAmount = 0;
                foreach ($cartItems as $item) {
                    $sku = $skus->get($item->product_sku_id);
                    $product = $sku?->product;

                    if (! $product || ! $product->is_published) {
                        throw new DomainException('販売終了または削除された商品が含まれているため、注文を確定できませんでした。');
                    }

                    if ($item->quantity > $sku->stock) {
                        throw new DomainException("「{$product->name}（{$sku->color_name} / {$sku->size}）」の在庫が不足しています（残り{$sku->stock}点）。");
                    }

                    $totalAmount += $product->price * $item->quantity;
                }

                // 決済完了前は Pending で作成し、他者の同時購入を防ぐため先に在庫を確保する
                $order = $user->orders()->create([
                    'order_number' => 'AFT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                    'status' => OrderStatus::Pending,
                    'total_amount' => $totalAmount,
                    'shipping_name' => $validated['shipping_name'],
                    'shipping_postal_code' => $validated['shipping_postal_code'],
                    'shipping_address' => $validated['shipping_address'],
                ]);

                foreach ($cartItems as $item) {
                    $sku = $skus->get($item->product_sku_id);
                    $product = $sku->product;

                    $order->items()->create([
                        'product_sku_id' => $sku->id,
                        'brand_id' => $product->brand_id,
                        'product_name' => $product->name,
                        'color_name' => $sku->color_name,
                        'size' => $sku->size,
                        'unit_price' => $product->price,
                        'quantity' => $item->quantity,
                    ]);

                    $sku->decrement('stock', $item->quantity);
                }

                $user->cartItems()->delete();

                return $order;
            });
        } catch (DomainException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        // トランザクション外で Stripe Checkout セッション作成
        try {
            $checkoutUrl = $stripe->createSession($order, $request->user()->email);
        } catch (Throwable $e) {
            report($e);
            $this->cancelPendingOrderAndRestoreStock($order);

            return redirect()
                ->route('orders.show', $order)
                ->with('error', '決済画面の起動に失敗しました（STRIPE_SECRET の設定をご確認ください）。確保した在庫は元に戻しました。');
        }

        return redirect()->away($checkoutUrl);
    }

    public function success(Request $request, Order $order, StripeCheckoutService $stripe): RedirectResponse
    {
        Gate::authorize('view', $order);

        if ($order->status === OrderStatus::Paid) {
            return redirect()->route('orders.show', $order)->with('status', 'すでに決済は完了しています。');
        }

        $sessionId = $request->query('session_id');
        if (! is_string($sessionId) || $sessionId === '') {
            return redirect()->route('orders.show', $order)->with('error', '決済セッション情報が見つかりませんでした。');
        }

        try {
            $paymentIntentId = $stripe->verifyPaidSession($sessionId, $order);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('orders.show', $order)->with('error', '決済状況の確認中にエラーが発生しました。');
        }

        if ($paymentIntentId === null) {
            return redirect()->route('orders.show', $order)->with('error', '決済の完了を確認できませんでした。');
        }

        $becamePaid = DB::transaction(function () use ($order, $paymentIntentId): bool {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Pending) {
                return false;
            }

            $lockedOrder->update([
                'status' => OrderStatus::Paid,
                'stripe_payment_intent_id' => $paymentIntentId !== '' ? $paymentIntentId : null,
            ]);

            return true;
        });

        if ($becamePaid) {
            try {
                Mail::to($request->user())->send(new OrderCompleted($order->fresh()));
            } catch (Throwable $e) {
                report($e);

                return redirect()
                    ->route('orders.show', $order)
                    ->with('status', '決済が完了し、ご注文が確定しました（確認メールの送信に失敗したため、こちらから内容をご確認ください）。');
            }
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('status', '決済が完了し、ご注文が確定しました！確認メールを送信しました。');
    }

    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

        $this->cancelPendingOrderAndRestoreStock($order);

        return redirect()
            ->route('orders.show', $order)
            ->with('error', '決済がキャンセルされたため、注文を取り消しました（在庫は元に戻っています）。');
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['items.brand', 'items.productSku.product']);

        return view('orders.show', compact('order'));
    }

    private function cancelPendingOrderAndRestoreStock(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Pending) {
                return;
            }

            $skuIds = $lockedOrder->items
                ->pluck('product_sku_id')
                ->filter()
                ->unique()
                ->sort()
                ->values();

            $skus = ProductSku::whereIn('id', $skuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($lockedOrder->items as $item) {
                if ($item->product_sku_id && ($sku = $skus->get($item->product_sku_id))) {
                    $sku->increment('stock', $item->quantity);
                }
            }

            $lockedOrder->update(['status' => OrderStatus::Cancelled]);
        });
    }
}
