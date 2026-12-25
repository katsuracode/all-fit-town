<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderPaymentService;
use App\Services\StripeCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class StripeWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        StripeCheckoutService $stripe,
        OrderPaymentService $orderPayment,
    ): Response {
        $signature = (string) $request->header('Stripe-Signature', '');

        try {
            $event = $stripe->constructWebhookEvent($request->getContent(), $signature);
        } catch (Throwable $e) {
            report($e);

            return response('Invalid webhook', 400);
        }

        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            $session = $event->data->object;
            $order = Order::where('stripe_checkout_session_id', $session->id)->first();

            if ($order !== null && $stripe->isValidPaidSession($session, $order)) {
                $orderPayment->markAsPaid($order, (string) ($session->payment_intent ?? ''), $session->id);
            }
        }

        if ($event->type === 'checkout.session.expired') {
            $session = $event->data->object;
            $order = Order::where('stripe_checkout_session_id', $session->id)->first();

            if ($order !== null) {
                $orderPayment->cancelPendingOrderAndRestoreStock($order);
            }
        }

        return response('OK', 200);
    }
}
