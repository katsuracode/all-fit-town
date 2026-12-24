<?php

namespace App\Services;

use App\Models\Order;
use Stripe\StripeClient;

class StripeCheckoutService
{
    private function client(): StripeClient
    {
        return new StripeClient((string) config('services.stripe.secret'));
    }

    /**
     * Stripe Checkout セッションを作成し、リダイレクト先URLを返す
     */
    public function createSession(Order $order, string $customerEmail): string
    {
        $order->loadMissing('items');

        $lineItems = $order->items->map(fn ($item): array => [
            'price_data' => [
                'currency' => 'jpy',
                'product_data' => [
                    'name' => "{$item->product_name}（{$item->color_name} / {$item->size}）",
                ],
                'unit_amount' => (int) $item->unit_price,
            ],
            'quantity' => (int) $item->quantity,
        ])->values()->all();

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $customerEmail,
            'line_items' => $lineItems,
            'client_reference_id' => (string) $order->id,
            'metadata' => [
                'order_number' => $order->order_number,
            ],
            'success_url' => route('orders.success', $order).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('orders.cancel', $order),
        ]);

        return (string) $session->url;
    }

    /**
     * 決済完了を Stripe API で検証し、有効なら PaymentIntent ID を返す
     */
    public function verifyPaidSession(string $sessionId, Order $order): ?string
    {
        $session = $this->client()->checkout->sessions->retrieve($sessionId);

        if ($session->payment_status !== 'paid') {
            return null;
        }

        if (($session->metadata['order_number'] ?? null) !== $order->order_number) {
            return null;
        }

        return (string) ($session->payment_intent ?? '');
    }
}
