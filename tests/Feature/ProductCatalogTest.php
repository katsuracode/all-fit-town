<?php

use App\Enums\ProductCategory;

use function Pest\Laravel\get;

test('キーワード検索で商品名の大文字・小文字を区別せずに絞り込める', function () {
    $brand = createTestBrand('Venum', 'venum');

    ['product' => $target] = createTestProductWithSku($brand, [
        'name' => 'PRO Compression Rashguard',
        'description' => '高耐久コンプレッションウェア。',
    ]);
    ['product' => $other] = createTestProductWithSku($brand, [
        'name' => 'Classic Cotton Hoodie',
        'description' => '日常使い向けフーディー。',
    ]);

    get(route('products.index', ['keyword' => 'pro']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->getCollection()->first()->is($target))
        ->assertSee($target->name)
        ->assertDontSee($other->name);
});

test('キーワード検索で説明文にのみ含まれる語句がヒットする', function () {
    $brand = createTestBrand('Nike', 'nike');

    ['product' => $target] = createTestProductWithSku($brand, [
        'name' => 'Basic Wind Shell',
        'description' => '撥水パッカブル仕様で早朝ランにも快適です。',
    ]);
    ['product' => $other] = createTestProductWithSku($brand, [
        'name' => 'Heavy Sweat Shorts',
        'description' => '厚手コットン素材のトレーニングショーツ。',
    ]);

    get(route('products.index', ['keyword' => 'パッカブル']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->getCollection()->first()->is($target))
        ->assertSee($target->name)
        ->assertDontSee($other->name);
});

test('キーワード検索でブランド名を大文字・小文字無視で横断検索できる（前後空白トリム対応）', function () {
    $brandA = createTestBrand('VANQUISH FITNESS', 'vanquish-fitness');
    $brandB = createTestBrand('Nike', 'nike');

    // 商品名・説明文にはブランド名を含めず、brands.name の横断検索を厳密に検証
    ['product' => $target] = createTestProductWithSku($brandA, [
        'name' => 'Essentials Oversized Tee',
        'description' => 'ドロップショルダーの定番トップス。',
    ]);
    ['product' => $other] = createTestProductWithSku($brandB, [
        'name' => 'Dri-FIT Legend Tee',
        'description' => '速乾性を高めた定番トップス。',
    ]);

    get(route('products.index', ['keyword' => '  vanquish  ']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->getCollection()->first()->is($target))
        ->assertSee($target->name)
        ->assertDontSee($other->name);
});

test('ブランド・カテゴリ・フィットネス種目でそれぞれ絞り込める', function () {
    $lululemon = createTestBrand('lululemon', 'lululemon');
    $venum = createTestBrand('Venum', 'venum');

    ['product' => $yogaBottoms] = createTestProductWithSku($lululemon, [
        'name' => 'Align High-Rise Pant',
        'category' => ProductCategory::Bottoms,
        'fitness_types' => ['yoga', 'running'],
    ]);
    ['product' => $yogaTops] = createTestProductWithSku($lululemon, [
        'name' => 'Align Tank Top',
        'category' => ProductCategory::Tops,
        'fitness_types' => ['yoga'],
    ]);
    ['product' => $combatBottoms] = createTestProductWithSku($venum, [
        'name' => 'Classic Fightshorts',
        'category' => ProductCategory::Bottoms,
        'fitness_types' => ['combat', 'hiit'],
    ]);

    $matchesIds = fn (array $expectedIds) => fn ($products): bool => collect($products->getCollection()->pluck('id'))
        ->sort()
        ->values()
        ->all() === collect($expectedIds)->sort()->values()->all();

    // ブランド絞り込み（slug指定）
    get(route('products.index', ['brand' => 'lululemon']))
        ->assertOk()
        ->assertViewHas('products', $matchesIds([$yogaBottoms->id, $yogaTops->id]))
        ->assertDontSee($combatBottoms->name);

    // カテゴリ絞り込み
    get(route('products.index', ['category' => ProductCategory::Bottoms->value]))
        ->assertOk()
        ->assertViewHas('products', $matchesIds([$yogaBottoms->id, $combatBottoms->id]))
        ->assertDontSee($yogaTops->name);

    // フィットネス種目絞り込み（jsonb配列）
    get(route('products.index', ['fitness_type' => 'yoga']))
        ->assertOk()
        ->assertViewHas('products', $matchesIds([$yogaBottoms->id, $yogaTops->id]))
        ->assertDontSee($combatBottoms->name);

    get(route('products.index', ['fitness_type' => 'combat']))
        ->assertOk()
        ->assertViewHas('products', $matchesIds([$combatBottoms->id]))
        ->assertDontSee($yogaBottoms->name)
        ->assertDontSee($yogaTops->name);
});

test('キーワード検索とブランド・カテゴリ・種目の複合絞り込みがAND条件で機能する', function () {
    $nike = createTestBrand('Nike', 'nike');
    $aybl = createTestBrand('AYBL', 'aybl');

    // 全条件一致（これだけヒットすれば orWhere のカッコ括りが正しく効いている）
    ['product' => $matched] = createTestProductWithSku($nike, [
        'name' => 'Legend Dry Tee',
        'category' => ProductCategory::Tops,
        'description' => '速乾メッシュを採用したトップス。',
        'fitness_types' => ['running', 'training'],
    ]);

    // 説明文は一致するがブランド違い
    ['product' => $wrongBrand] = createTestProductWithSku($aybl, [
        'name' => 'Seamless Crop Top',
        'category' => ProductCategory::Tops,
        'description' => '速乾メッシュを採用したトップス。',
        'fitness_types' => ['running'],
    ]);

    // 説明文・ブランド・種目は一致するがカテゴリ違い
    ['product' => $wrongCategory] = createTestProductWithSku($nike, [
        'name' => 'Stride Mesh Shorts',
        'category' => ProductCategory::Bottoms,
        'description' => '速乾メッシュを採用したショーツ。',
        'fitness_types' => ['running'],
    ]);

    // 説明文・ブランド・カテゴリは一致するが種目違い
    ['product' => $wrongType] = createTestProductWithSku($nike, [
        'name' => 'Heavy Lifting Tee',
        'category' => ProductCategory::Tops,
        'description' => '速乾メッシュを採用したウェア。',
        'fitness_types' => ['training'],
    ]);

    get(route('products.index', [
        'keyword' => '速乾メッシュ',
        'brand' => 'nike',
        'category' => ProductCategory::Tops->value,
        'fitness_type' => 'running',
    ]))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->getCollection()->first()->is($matched))
        ->assertSee($matched->name)
        ->assertDontSee($wrongBrand->name)
        ->assertDontSee($wrongCategory->name)
        ->assertDontSee($wrongType->name);
});

test('非公開商品は一覧と検索結果に表示されず、詳細画面は404になる', function () {
    $brand = createTestBrand('Venum', 'venum');

    ['product' => $published] = createTestProductWithSku($brand, [
        'name' => 'Published Fight Gear',
        'slug' => 'published-fight-gear',
        'description' => '公開テスト用のギアです。',
        'is_published' => true,
    ]);
    ['product' => $draft] = createTestProductWithSku($brand, [
        'name' => 'Draft Track Jacket',
        'slug' => 'draft-track-jacket',
        'description' => '非公開テスト用のジャケットです。',
        'is_published' => false,
    ]);

    // 一覧表示から除外される
    get(route('products.index'))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->getCollection()->first()->is($published))
        ->assertSee($published->name)
        ->assertDontSee($draft->name);

    // キーワードで直接検索しても除外される
    get(route('products.index', ['keyword' => 'draft']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 0)
        ->assertDontSee($draft->name);

    // 詳細画面：公開は200、非公開は404
    get(route('products.show', $published))->assertOk();
    get(route('products.show', $draft))->assertNotFound();
});
