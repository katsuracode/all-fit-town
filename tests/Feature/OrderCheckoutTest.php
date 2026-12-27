<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Mail\OrderCompleted;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\StripeCheckoutService;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\mock;

test('注文送信時にPending注文が作成されて在庫が仮確保され、Stripe Checkout画面へリダイレクトされる', function () {
    Mail::fake();

    $brandA = createTestBrand('VANQUISH FITNESS', 'vanquish-fitness');
    $brandB = createTestBrand('Nike', 'nike');

    ['product' => $productA, 'sku' => $skuA] = createTestProductWithSku(
        $brandA,
        ['name' => 'Oversized T-Shirt', 'price' => 5500],
        ['color_name' => 'ブラック', 'size' => 'L', 'stock' => 10]
    );
    ['product' => $productB, 'sku' => $skuB] = createTestProductWithSku(
        $brandB,
        ['name' => 'Running Shorts', 'price' => 3850],
        ['color_name' => 'ネイビー', 'size' => 'M', 'stock' => 5]
    );

    $customer = User::factory()->create(['role' => UserRole::Customer]);

    CartItem::create(['user_id' => $customer->id, 'product_sku_id' => $skuA->id, 'quantity' => 2]);
    CartItem::create(['user_id' => $customer->id, 'product_sku_id' => $skuB->id, 'quantity' => 3]);

    mock(StripeCheckoutService::class)
        ->shouldReceive('createSession')
        ->once()
        ->andReturn([
            'id' => 'cs_test_dummy',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_dummy',
        ]);

    actingAs($customer)
        ->post(route('orders.store'), [
            'shipping_name' => '注文 太郎',
            'shipping_postal_code' => '150-0001',
            'shipping_address' => '東京都渋谷区神宮前1-2-3',
            'total_amount' => 1,
        ])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_dummy');

    $order = Order::firstOrFail();

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'user_id' => $customer->id,
        'status' => OrderStatus::Pending->value,
        'total_amount' => 22550,
        'stripe_checkout_session_id' => 'cs_test_dummy',
    ]);

    expect($skuA->fresh()->stock)->toBe(8);
    expect($skuB->fresh()->stock)->toBe(2);
    expect($customer->cartItems()->count())->toBe(0);

    // 決済完了コールバック前なのでメールはまだ送られない
    Mail::assertNothingSent();
});

test('Stripe決済完了コールバックでPaidに確定し、OrderCompletedメールが送信される', function () {
    Mail::fake();

    $brand = createTestBrand('VANQUISH FITNESS', 'vanquish-fitness');
    ['product' => $product, 'sku' => $sku] = createTestProductWithSku($brand, ['price' => 5500]);
    $customer = User::factory()->create(['role' => UserRole::Customer]);

    $order = Order::create([
        'order_number' => 'AFT-20261224-PAY001',
        'user_id' => $customer->id,
        'status' => OrderStatus::Pending,
        'total_amount' => 5500,
        'shipping_name' => '注文 太郎',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
    ]);

    $order->items()->create([
        'product_sku_id' => $sku->id,
        'brand_id' => $brand->id,
        'product_name' => $product->name,
        'color_name' => $sku->color_name,
        'size' => $sku->size,
        'unit_price' => 5500,
        'quantity' => 1,
    ]);

    mock(StripeCheckoutService::class)
        ->shouldReceive('verifyPaidSession')
        ->once()
        ->with('cs_test_paid_123', Mockery::on(fn (Order $arg): bool => $arg->is($order)))
        ->andReturn('pi_test_999999');

    actingAs($customer)
        ->get(route('orders.success', ['order' => $order, 'session_id' => 'cs_test_paid_123']))
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHas('status');

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => OrderStatus::Paid->value,
        'stripe_payment_intent_id' => 'pi_test_999999',
    ]);

    Mail::assertSent(OrderCompleted::class, function (OrderCompleted $mail) use ($customer, $order): bool {
        return $mail->hasTo($customer->email) && $mail->order->is($order);
    });
});

test('Stripe決済キャンセル時はCancelledになり確保していた在庫が元に戻る', function () {
    Mail::fake();

    $brand = createTestBrand('Nike', 'nike');
    ['product' => $product, 'sku' => $sku] = createTestProductWithSku($brand, ['price' => 3850], ['stock' => 7]);
    $customer = User::factory()->create(['role' => UserRole::Customer]);

    $order = Order::create([
        'order_number' => 'AFT-20261224-CAN002',
        'user_id' => $customer->id,
        'status' => OrderStatus::Pending,
        'total_amount' => 7700,
        'shipping_name' => '注文 太郎',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
    ]);

    $order->items()->create([
        'product_sku_id' => $sku->id,
        'brand_id' => $brand->id,
        'product_name' => $product->name,
        'color_name' => $sku->color_name,
        'size' => $sku->size,
        'unit_price' => 3850,
        'quantity' => 2,
    ]);

    actingAs($customer)
        ->get(route('orders.cancel', $order))
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHas('error');

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => OrderStatus::Cancelled->value,
    ]);

    expect($sku->fresh()->stock)->toBe(9);
    Mail::assertNothingSent();
});

test('在庫不足のときはStripeに遷移せずロールバックされる', function () {
    Mail::fake();

    $brand = createTestBrand('lululemon', 'lululemon');
    ['sku' => $sku] = createTestProductWithSku($brand, ['price' => 13800], ['stock' => 2]);

    $customer = User::factory()->create(['role' => UserRole::Customer]);
    CartItem::create(['user_id' => $customer->id, 'product_sku_id' => $sku->id, 'quantity' => 5]);

    mock(StripeCheckoutService::class)->shouldNotReceive('createSession');

    actingAs($customer)
        ->post(route('orders.store'), [
            'shipping_name' => '注文 太郎',
            'shipping_postal_code' => '150-0001',
            'shipping_address' => '東京都渋谷区神宮前1-2-3',
        ])
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('error');

    expect(Order::count())->toBe(0);
    expect(OrderItem::count())->toBe(0);
    expect($sku->fresh()->stock)->toBe(2);
    expect($customer->cartItems()->count())->toBe(1);

    Mail::assertNothingSent();
});
