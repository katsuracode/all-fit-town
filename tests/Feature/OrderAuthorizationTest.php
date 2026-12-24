<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Tests\TestCase;

test('購入者本人は自分の注文詳細を閲覧できる', function () {
    $brand = createTestBrand('Venum', 'venum');
    ['product' => $product, 'sku' => $sku] = createTestProductWithSku($brand, ['price' => 7920]);
    $owner = User::factory()->create(['role' => UserRole::Customer]);

    $order = Order::create([
        'order_number' => 'AFT-20261224-OWN001',
        'user_id' => $owner->id,
        'status' => OrderStatus::Paid,
        'total_amount' => 7920,
        'shipping_name' => '本人 太郎',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
    ]);

    $order->items()->create([
        'product_sku_id' => $sku->id,
        'brand_id' => $brand->id,
        'product_name' => $product->name,
        'color_name' => $sku->color_name,
        'size' => $sku->size,
        'unit_price' => 7920,
        'quantity' => 1,
    ]);

    /** @var TestCase $this */
    $this->actingAs($owner)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('AFT-20261224-OWN001');
});

test('別ユーザー・ブランド担当者・運営管理者は他人の注文詳細にアクセスすると403になる', function () {
    $brand = createTestBrand('Venum', 'venum');
    ['product' => $product, 'sku' => $sku] = createTestProductWithSku($brand, ['price' => 7920]);

    $owner = User::factory()->create(['role' => UserRole::Customer]);
    $otherCustomer = User::factory()->create(['role' => UserRole::Customer]);
    $brandManager = createBrandManager($brand);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $order = Order::create([
        'order_number' => 'AFT-20261224-SEC001',
        'user_id' => $owner->id,
        'status' => OrderStatus::Paid,
        'total_amount' => 7920,
        'shipping_name' => '本人 太郎',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
    ]);

    $order->items()->create([
        'product_sku_id' => $sku->id,
        'brand_id' => $brand->id,
        'product_name' => $product->name,
        'color_name' => $sku->color_name,
        'size' => $sku->size,
        'unit_price' => 7920,
        'quantity' => 1,
    ]);

    /** @var TestCase $this */
    $this->actingAs($otherCustomer)->get(route('orders.show', $order))->assertForbidden();
    $this->actingAs($brandManager)->get(route('orders.show', $order))->assertForbidden();
    $this->actingAs($admin)->get(route('orders.show', $order))->assertForbidden();
});

test('未ログインユーザーは注文詳細にアクセスするとログイン画面へリダイレクトされる', function () {
    $owner = User::factory()->create(['role' => UserRole::Customer]);

    $order = Order::create([
        'order_number' => 'AFT-20261224-GST001',
        'user_id' => $owner->id,
        'status' => OrderStatus::Paid,
        'total_amount' => 5000,
        'shipping_name' => '本人 太郎',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
    ]);

    /** @var TestCase $this */
    $this->get(route('orders.show', $order))
        ->assertRedirect(route('login'));
});
