<?php

namespace App\Services;

use App\Models\Order;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeCheckoutService
{
    private function client(): StripeClient
    {
        return new StripeClient((string) config('services.stripe.secret'));
    }

    /**
     * @return array{id: string, url: string}
     */
    public function createSession(Order $order, string $customerEmail): array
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

        return [
            'id' => (string) $session->id,
            'url' => (string) $session->url,
        ];
    }

    public function retrieveSession(string $sessionId): Session
    {
        return $this->client()->checkout->sessions->retrieve($sessionId);
    }

    public function expireSession(string $sessionId): void
    {
        $this->client()->checkout->sessions->expire($sessionId);
    }

    public function verifyPaidSession(string $sessionId, Order $order): ?string
    {
        $session = $this->retrieveSession($sessionId);

        if (! $this->isValidPaidSession($session, $order)) {
            return null;
        }

        return (string) ($session->payment_intent ?? '');
    }

    public function isValidPaidSession(Session $session, Order $order): bool
    {
        if ($order->stripe_checkout_session_id !== null && $session->id !== $order->stripe_checkout_session_id) {
            return false;
        }

        return $session->payment_status === 'paid'
            && ($session->metadata['order_number'] ?? null) === $order->order_number
            && ($session->client_reference_id === null || (string) $session->client_reference_id === (string) $order->id)
            && strtolower((string) $session->currency) === 'jpy'
            && (int) $session->amount_total === (int) $order->total_amount;
    }

    public function constructWebhookEvent(string $payload, string $signature): Event
    {
        $secret = (string) config('services.stripe.webhook_secret');
        if ($secret === '') {
            throw new RuntimeException('Stripe webhook secret is not configured.');
        }

        return Webhook::constructEvent($payload, $signature, $secret);
    }
}
