<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Mail\OrderCompleted;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\call;

function sendSignedStripeWebhook(array $eventPayload, string $secret = 'whsec_test_secret', ?string $signatureOverride = null)
{
    $payload = json_encode($eventPayload, JSON_THROW_ON_ERROR);
    $timestamp = time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
    $header = $signatureOverride ?? "t={$timestamp},v1={$signature}";

    return call(
        'POST',
        route('webhooks.stripe'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $header,
        ],
        $payload
    );
}

function createPendingOrderForWebhook(string $sessionId, int $unitPrice = 5500, int $quantity = 2, int $stock = 5): array
{
    $brand = createTestBrand('VANQUISH FITNESS', 'vanquish-fitness-'.uniqid());
    ['product' => $product, 'sku' => $sku] = createTestProductWithSku(
        $brand,
        ['price' => $unitPrice],
        ['stock' => $stock]
    );
    $customer = User::factory()->create(['role' => UserRole::Customer]);

    $order = Order::create([
        'order_number' => 'AFT-20261225-'.strtoupper(substr(uniqid(), -6)),
        'user_id' => $customer->id,
        'status' => OrderStatus::Pending,
        'total_amount' => $unitPrice * $quantity,
        'shipping_name' => 'Webhook 太郎',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
        'stripe_checkout_session_id' => $sessionId,
    ]);

    $order->items()->create([
        'product_sku_id' => $sku->id,
        'brand_id' => $brand->id,
        'product_name' => $product->name,
        'color_name' => $sku->color_name,
        'size' => $sku->size,
        'unit_price' => $unitPrice,
        'quantity' => $quantity,
    ]);

    return compact('order', 'sku', 'customer');
}

beforeEach(function () {
    config(['services.stripe.webhook_secret' => 'whsec_test_secret']);
});

test('正しい署名のcompleted Webhookで注文がPaidになりメールが1通送信される（再送されても冪等）', function () {
    Mail::fake();
    ['order' => $order, 'customer' => $customer] = createPendingOrderForWebhook('cs_test_wh_paid_001', 5500, 2);

    $event = [
        'id' => 'evt_test_001',
        'object' => 'event',
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_wh_paid_001',
                'object' => 'checkout.session',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_wh_001',
                'currency' => 'jpy',
                'amount_total' => 11000,
                'client_reference_id' => (string) $order->id,
                'metadata' => ['order_number' => $order->order_number],
            ],
        ],
    ];

    // 1回目
    sendSignedStripeWebhook($event)->assertOk();

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => OrderStatus::Paid->value,
        'stripe_payment_intent_id' => 'pi_test_wh_001',
        'stripe_checkout_session_id' => 'cs_test_wh_paid_001',
    ]);

    // 2回目（再送）：メールが二重送信されない
    sendSignedStripeWebhook($event)->assertOk();

    Mail::assertSent(OrderCompleted::class, 1);
    Mail::assertSent(OrderCompleted::class, fn (OrderCompleted $mail): bool => $mail->hasTo($customer->email));
});

test('金額が一致しないcompleted WebhookではPaidに遷移しない', function () {
    Mail::fake();
    ['order' => $order] = createPendingOrderForWebhook('cs_test_wh_mismatch', 5500, 2);

    $event = [
        'id' => 'evt_test_mismatch',
        'object' => 'event',
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_wh_mismatch',
                'object' => 'checkout.session',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_mismatch',
                'currency' => 'jpy',
                'amount_total' => 100, // 不一致
                'client_reference_id' => (string) $order->id,
                'metadata' => ['order_number' => $order->order_number],
            ],
        ],
    ];

    sendSignedStripeWebhook($event)->assertOk();

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => OrderStatus::Pending->value,
    ]);
    Mail::assertNothingSent();
});

test('不正な署名のWebhookはHTTP 400になる', function () {
    Mail::fake();
    ['order' => $order] = createPendingOrderForWebhook('cs_test_wh_bad_sig');

    $event = [
        'id' => 'evt_test_bad_sig',
        'object' => 'event',
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_wh_bad_sig',
                'object' => 'checkout.session',
                'payment_status' => 'paid',
                'currency' => 'jpy',
                'amount_total' => $order->total_amount,
            ],
        ],
    ];

    sendSignedStripeWebhook($event, signatureOverride: 't=12345,v1=invalid_signature')
        ->assertStatus(400);

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => OrderStatus::Pending->value,
    ]);
    Mail::assertNothingSent();
});

test('expired Webhookが複数回届いても在庫が二重に戻らない', function () {
    ['order' => $order, 'sku' => $sku] = createPendingOrderForWebhook('cs_test_wh_exp', 5500, 2, stock: 5);

    $event = [
        'id' => 'evt_test_exp',
        'object' => 'event',
        'type' => 'checkout.session.expired',
        'data' => [
            'object' => [
                'id' => 'cs_test_wh_exp',
                'object' => 'checkout.session',
                'status' => 'expired',
                'payment_status' => 'unpaid',
            ],
        ],
    ];

    sendSignedStripeWebhook($event)->assertOk();
    sendSignedStripeWebhook($event)->assertOk();

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => OrderStatus::Cancelled->value,
    ]);
    expect($sku->fresh()->stock)->toBe(7); // 5 + 2（9にならない）
});

test('決済済み注文にexpired Webhookが届いても状態と在庫は変わらない', function () {
    ['order' => $order, 'sku' => $sku] = createPendingOrderForWebhook('cs_test_wh_paid_exp', 5500, 2, stock: 5);
    $order->update(['status' => OrderStatus::Paid]);

    $event = [
        'id' => 'evt_test_paid_exp',
        'object' => 'event',
        'type' => 'checkout.session.expired',
        'data' => [
            'object' => [
                'id' => 'cs_test_wh_paid_exp',
                'object' => 'checkout.session',
                'status' => 'expired',
                'payment_status' => 'unpaid',
            ],
        ],
    ];

    sendSignedStripeWebhook($event)->assertOk();

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => OrderStatus::Paid->value,
    ]);
    expect($sku->fresh()->stock)->toBe(5);
});

test('DBに存在しないセッションIDのWebhookでもHTTP 200で正常終了する', function () {
    $event = [
        'id' => 'evt_test_unknown',
        'object' => 'event',
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_non_existent',
                'object' => 'checkout.session',
                'payment_status' => 'paid',
                'currency' => 'jpy',
                'amount_total' => 5000,
            ],
        ],
    ];

    sendSignedStripeWebhook($event)->assertOk();
});
