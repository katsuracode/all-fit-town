<?php

use App\Enums\ProductCategory;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function createTestBrand(string $name, string $slug): Brand
{
    return Brand::create([
        'name' => $name,
        'slug' => $slug,
        'description' => "{$name} テスト用ブランド",
    ]);
}

function createBrandManager(Brand $brand, ?string $email = null): User
{
    return User::factory()->create([
        'email' => $email ?? "manager-{$brand->slug}@example.com",
        'role' => UserRole::BrandManager,
        'brand_id' => $brand->id,
    ]);
}

/**
 * @return array{product: Product, sku: ProductSku}
 */
function createTestProductWithSku(Brand $brand, array $productOverrides = [], array $skuOverrides = []): array
{
    $token = Str::lower(Str::random(6));

    $product = Product::create(array_merge([
        'brand_id' => $brand->id,
        'category' => ProductCategory::Tops,
        'name' => "{$brand->name} テスト商品 {$token}",
        'slug' => "{$brand->slug}-item-{$token}",
        'description' => 'テスト用の商品説明です。',
        'price' => 5000,
        'fitness_types' => ['training'],
        'is_published' => true,
    ], $productOverrides));

    $sku = ProductSku::create(array_merge([
        'product_id' => $product->id,
        'sku_code' => Str::upper("{$brand->slug}-{$token}"),
        'color_name' => 'ブラック',
        'color_code' => '#111111',
        'size' => 'M',
        'stock' => 10,
    ], $skuOverrides));

    return ['product' => $product, 'sku' => $sku];
}
