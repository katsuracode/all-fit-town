<?php

namespace App\Services;

use App\Enums\OrderStatus; // 先頭に追加
use App\Mail\OrderCompleted;          // 先頭に追加
use App\Models\Order;
use App\Models\ProductSku;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderPaymentService
{
    /**
     * @return array{updated: bool, mail_sent: bool, order: Order}
     */
    public function markAsPaid(Order $order, string $paymentIntentId, ?string $sessionId = null): array
    {
        /** @var array{updated: bool, order: Order} $result */
        $result = DB::transaction(function () use ($order, $paymentIntentId, $sessionId): array {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Pending) {
                return ['updated' => false, 'order' => $lockedOrder];
            }

            $attributes = [
                'status' => OrderStatus::Paid,
                'stripe_payment_intent_id' => $paymentIntentId !== '' ? $paymentIntentId : null,
            ];

            if ($sessionId !== null && $lockedOrder->stripe_checkout_session_id === null) {
                $attributes['stripe_checkout_session_id'] = $sessionId;
            }

            $lockedOrder->update($attributes);

            return ['updated' => true, 'order' => $lockedOrder->fresh()];
        });

        $mailSent = false;
        $user = $result['order']->user;

        Log::channel('stderr')->info('mail_debug_start', [
            'order' => $result['order']->order_number,
            'updated' => $result['updated'],
            'status' => $result['order']->status->value,
            'has_user' => $user !== null,
            'mailer' => config('mail.default'),
            'inbox_id' => config('mail.mailers.mailtrap_sandbox.inbox_id'),
            'token_filled' => filled(config('mail.mailers.mailtrap_sandbox.api_token')),
            'from' => config('mail.from.address'),
            'queue' => config('queue.default'),
        ]);

        if ($result['updated'] && $user !== null) {
            try {
                Mail::to($user)->send(new OrderCompleted($result['order']));
                $mailSent = true;
                Log::channel('stderr')->info('mail_debug_sent', [
                    'order' => $result['order']->order_number,
                ]);
            } catch (Throwable $e) {
                Log::channel('stderr')->error('mail_debug_failed', [
                    'order' => $result['order']->order_number,
                    'error_class' => $e::class,
                    'message' => $e->getMessage(),
                    'response' => $e instanceof RequestException ? $e->response->body() : null,
                ]);
                report($e);
            }
        }

        return [
            'updated' => $result['updated'],
            'mail_sent' => $mailSent,
            'order' => $result['order'],
        ];
    }

    public function cancelPendingOrderAndRestoreStock(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Pending) {
                return false;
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

            return true;
        });
    }
}
