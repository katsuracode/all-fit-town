<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Tests\TestCase;

test('1つの注文に複数ブランドの商品が含まれていても、各ブランド担当者は自社分の売上・明細のみ閲覧できる', function () {
    $brandA = createTestBrand('VANQUISH FITNESS', 'vanquish-fitness');
    $brandB = createTestBrand('Nike', 'nike');

    $managerA = createBrandManager($brandA);
    $managerB = createBrandManager($brandB);
    $customer = User::factory()->create(['role' => UserRole::Customer]);

    ['product' => $productA, 'sku' => $skuA] = createTestProductWithSku($brandA, [
        'name' => 'VANQUISH テストTシャツ',
        'price' => 5500,
    ]);
    ['product' => $productB, 'sku' => $skuB] = createTestProductWithSku($brandB, [
        'name' => 'Nike テストショーツ',
        'price' => 3850,
    ]);

    // 2ブランド混在の確定済み注文（A: 5,500×2=11,000 / B: 3,850×3=11,550）
    $mixedOrder = Order::create([
        'order_number' => 'AFT-20261224-MIX001',
        'user_id' => $customer->id,
        'status' => OrderStatus::Paid,
        'total_amount' => 22550,
        'shipping_name' => 'テスト 購入者',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
    ]);

    $mixedOrder->items()->create([
        'product_sku_id' => $skuA->id,
        'brand_id' => $brandA->id,
        'product_name' => $productA->name,
        'color_name' => $skuA->color_name,
        'size' => $skuA->size,
        'unit_price' => 5500,
        'quantity' => 2,
    ]);

    $mixedOrder->items()->create([
        'product_sku_id' => $skuB->id,
        'brand_id' => $brandB->id,
        'product_name' => $productB->name,
        'color_name' => $skuB->color_name,
        'size' => $skuB->size,
        'unit_price' => 3850,
        'quantity' => 3,
    ]);

    // キャンセル済み注文（集計対象外の確認用）
    $cancelledOrder = Order::create([
        'order_number' => 'AFT-20261224-CAN001',
        'user_id' => $customer->id,
        'status' => OrderStatus::Cancelled,
        'total_amount' => 5500,
        'shipping_name' => 'テスト 購入者',
        'shipping_postal_code' => '150-0001',
        'shipping_address' => '東京都渋谷区神宮前1-2-3',
    ]);

    $cancelledOrder->items()->create([
        'product_sku_id' => $skuA->id,
        'brand_id' => $brandA->id,
        'product_name' => $productA->name,
        'color_name' => $skuA->color_name,
        'size' => $skuA->size,
        'unit_price' => 5500,
        'quantity' => 1,
    ]);

    /** @var TestCase $this */

    // Brand A 担当者：自社分（11,000円 / 2点 / 1件）のみ集計され、キャンセル分は除外される
    $this->actingAs($managerA)
        ->get(route('brand.dashboard'))
        ->assertOk()
        ->assertViewHas('totalSales', 11000)
        ->assertViewHas('monthlySales', 11000)
        ->assertViewHas('totalQuantity', 2)
        ->assertViewHas('totalOrders', 1)
        ->assertViewHas('filteredSales', 11000)
        ->assertViewHas('orderItems', fn ($items) => $items->count() === 2
            && $items->getCollection()->every(fn ($item) => $item->brand_id === $brandA->id))
        ->assertSee('AFT-20261224-MIX001')
        ->assertSee($productA->name)
        ->assertDontSee($productB->name)
        ->assertDontSee($customer->email)
        ->assertDontSee('東京都渋谷区神宮前1-2-3');

    // Brand A 担当者：ステータス絞り込み（注文確定のみ）
    $this->actingAs($managerA)
        ->get(route('brand.dashboard', ['status' => OrderStatus::Paid->value]))
        ->assertOk()
        ->assertViewHas('filteredSales', 11000)
        ->assertViewHas('orderItems', fn ($items) => $items->count() === 1
            && $items->first()->order->status === OrderStatus::Paid);

    // Brand B 担当者：自社分（11,550円 / 3点 / 1件）のみ閲覧できる
    $this->actingAs($managerB)
        ->get(route('brand.dashboard'))
        ->assertOk()
        ->assertViewHas('totalSales', 11550)
        ->assertViewHas('monthlySales', 11550)
        ->assertViewHas('totalQuantity', 3)
        ->assertViewHas('totalOrders', 1)
        ->assertViewHas('filteredSales', 11550)
        ->assertViewHas('orderItems', fn ($items) => $items->count() === 1
            && $items->first()->brand_id === $brandB->id)
        ->assertSee('AFT-20261224-MIX001')
        ->assertSee($productB->name)
        ->assertDontSee($productA->name);
});

test('一般購入者はブランドダッシュボードにアクセスすると403になる', function () {
    $customer = User::factory()->create(['role' => UserRole::Customer]);

    /** @var TestCase $this */
    $this->actingAs($customer)
        ->get(route('brand.dashboard'))
        ->assertForbidden();
});
