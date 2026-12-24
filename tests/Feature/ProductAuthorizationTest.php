<?php

use App\Enums\ProductCategory;
use App\Enums\UserRole;
use App\Models\User;
use Tests\TestCase;

test('他社ブランドの商品の編集画面・更新・削除はすべて403になり変更されない', function () {
    $brandA = createTestBrand('VANQUISH FITNESS', 'vanquish-fitness');
    $brandB = createTestBrand('AYBL', 'aybl');

    $managerA = createBrandManager($brandA);
    ['product' => $productB, 'sku' => $skuB] = createTestProductWithSku($brandB, [
        'name' => 'AYBL 元の商品名',
        'price' => 7600,
    ]);

    /** @var TestCase $this */
    // 編集画面アクセス
    $this->actingAs($managerA)
        ->get(route('brand.products.edit', $productB))
        ->assertForbidden();

    // 更新リクエスト（バリデーションを通過する正常データで403を確認）
    $this->actingAs($managerA)
        ->put(route('brand.products.update', $productB), [
            'name' => '不正に書き換えられた商品名',
            'category' => ProductCategory::Bottoms->value,
            'price' => 100,
            'description' => '不正更新テスト',
            'fitness_types' => ['yoga'],
            'is_published' => '1',
            'skus' => [
                [
                    'id' => $skuB->id,
                    'sku_code' => $skuB->sku_code,
                    'color_name' => $skuB->color_name,
                    'color_code' => $skuB->color_code,
                    'size' => $skuB->size,
                    'stock' => 999,
                ],
            ],
        ])
        ->assertForbidden();

    // 削除リクエスト
    $this->actingAs($managerA)
        ->delete(route('brand.products.destroy', $productB))
        ->assertForbidden();

    $productB->refresh();
    expect($productB->name)->toBe('AYBL 元の商品名');
    expect($productB->price)->toBe(7600);
    expect($productB->trashed())->toBeFalse();
});

test('自社商品の編集画面にはアクセスでき、一般購入者はブランド管理画面にアクセスできない', function () {
    $brandA = createTestBrand('VANQUISH FITNESS', 'vanquish-fitness');
    $managerA = createBrandManager($brandA);
    ['product' => $productA] = createTestProductWithSku($brandA);

    $customer = User::factory()->create(['role' => UserRole::Customer]);

    /** @var TestCase $this */
    $this->actingAs($managerA)
        ->get(route('brand.products.edit', $productA))
        ->assertOk();

    $this->actingAs($customer)
        ->get(route('brand.products.index'))
        ->assertForbidden();
});
