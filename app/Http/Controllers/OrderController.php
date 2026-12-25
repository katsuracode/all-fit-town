<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductSku;
use App\Services\OrderPaymentService;
use App\Services\StripeCheckoutService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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

    public function store(
        Request $request,
        StripeCheckoutService $stripe,
        OrderPaymentService $orderPayment,
    ): RedirectResponse {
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
            $session = $stripe->createSession($order, $request->user()->email);
            $order->update(['stripe_checkout_session_id' => $session['id']]);
        } catch (Throwable $e) {
            report($e);
            $orderPayment->cancelPendingOrderAndRestoreStock($order);

            return redirect()
                ->route('orders.show', $order)
                ->with('error', '決済画面の起動に失敗しました。時間をおいて再度お試しください。確保した在庫は元に戻しました。');
        }

        return redirect()->away($session['url']);
    }

    public function success(
        Request $request,
        Order $order,
        StripeCheckoutService $stripe,
        OrderPaymentService $orderPayment,
    ): RedirectResponse {
        Gate::authorize('view', $order);

        if (in_array($order->status, [OrderStatus::Paid, OrderStatus::Shipped], true)) {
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
            return redirect()->route('orders.show', $order)->with('error', '決済の完了または金額の一致を確認できませんでした。');
        }

        $result = $orderPayment->markAsPaid($order, $paymentIntentId, $sessionId);

        if (! $result['updated']) {
            return match ($result['order']->status) {
                OrderStatus::Paid, OrderStatus::Shipped => redirect()
                    ->route('orders.show', $order)
                    ->with('status', 'すでに決済は完了しています。'),
                OrderStatus::Cancelled => redirect()
                    ->route('orders.show', $order)
                    ->with('error', 'この注文はすでにキャンセルされています。カード決済が実行されている場合はサポートまでご連絡ください。'),
                default => redirect()
                    ->route('orders.show', $order)
                    ->with('error', '注文状態を確認できませんでした。'),
            };
        }

        $message = $result['mail_sent']
            ? '決済が完了し、ご注文が確定しました！確認メールを送信しました。'
            : '決済が完了し、ご注文が確定しました（確認メールの送信に失敗したため、こちらから内容をご確認ください）。';

        return redirect()->route('orders.show', $order)->with('status', $message);
    }

    public function cancel(
        Order $order,
        StripeCheckoutService $stripe,
        OrderPaymentService $orderPayment,
    ): RedirectResponse {
        Gate::authorize('view', $order);

        if ($order->status !== OrderStatus::Pending) {
            return redirect()->route('orders.show', $order)->with('status', 'この注文はすでに確定またはキャンセル済みです。');
        }

        if ($order->stripe_checkout_session_id !== null) {
            try {
                $session = $stripe->retrieveSession($order->stripe_checkout_session_id);

                // すでに決済完了している場合はキャンセルせず確定させる
                if ($stripe->isValidPaidSession($session, $order)) {
                    $orderPayment->markAsPaid($order, (string) ($session->payment_intent ?? ''), $session->id);

                    return redirect()
                        ->route('orders.show', $order)
                        ->with('status', '決済の完了を確認したため、ご注文を確定しました。');
                }

                // 未決済のセッションがまだ開いていれば失効させ、元タブでの後続決済を遮断する
                if ($session->status === 'open') {
                    $stripe->expireSession($session->id);
                }
            } catch (Throwable $e) {
                report($e);

                return redirect()
                    ->route('orders.show', $order)
                    ->with('error', '決済状態を確認できなかったため、キャンセルを保留しました。時間をおいて再度お試しください。');
            }
        }

        $orderPayment->cancelPendingOrderAndRestoreStock($order);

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
}
