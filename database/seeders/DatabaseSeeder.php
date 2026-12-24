<?php

namespace Database\Seeders;

use App\Enums\ProductCategory;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. ブランド登録（実在5ブランド）
        $brandDefs = [
            [
                'name' => 'VANQUISH FITNESS',
                'slug' => 'vanquish-fitness',
                'description' => 'ヴァンキッシュ フィットネス：英国発のハードコア＆ストリート系トレーニングウェアブランド',
            ],
            [
                'name' => 'AYBL',
                'slug' => 'aybl',
                'description' => 'エイブル：シームレスレギンスやスポーツブラが定番のフィットネスウェアブランド',
            ],
            [
                'name' => 'lululemon',
                'slug' => 'lululemon',
                'description' => 'ルルレモン：ヨガ・ランニング・日常使いまで支える高機能テクニカルアパレル',
            ],
            [
                'name' => 'Nike',
                'slug' => 'nike',
                'description' => 'ナイキ：Dri-FITなど機能素材を軸にランニングからトレーニングまで幅広く展開',
            ],
            [
                'name' => 'Venum',
                'slug' => 'venum',
                'description' => 'ヴェナム：格闘技・コンバットスポーツや高負荷トレ向けの高耐久ギア・ウェア',
            ],
        ];

        $brands = [];
        foreach ($brandDefs as $def) {
            $brands[$def['slug']] = Brand::create($def);
        }

        // 2. テスト用アカウント（パスワードは全て password）
        $password = Hash::make('password');

        $accounts = [
            ['name' => '一般購入者 太郎', 'email' => 'customer@example.com', 'role' => UserRole::Customer, 'brand' => null],
            ['name' => 'VANQUISH 担当者', 'email' => 'vanquish@example.com', 'role' => UserRole::BrandManager, 'brand' => 'vanquish-fitness'],
            ['name' => 'AYBL 担当者', 'email' => 'aybl@example.com', 'role' => UserRole::BrandManager, 'brand' => 'aybl'],
            ['name' => 'lululemon 担当者', 'email' => 'lululemon@example.com', 'role' => UserRole::BrandManager, 'brand' => 'lululemon'],
            ['name' => 'Nike 担当者', 'email' => 'nike@example.com', 'role' => UserRole::BrandManager, 'brand' => 'nike'],
            ['name' => 'Venum 担当者', 'email' => 'venum@example.com', 'role' => UserRole::BrandManager, 'brand' => 'venum'],
            ['name' => '運営管理者', 'email' => 'admin@example.com', 'role' => UserRole::Admin, 'brand' => null],
        ];

        foreach ($accounts as $account) {
            User::create([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => $password,
                'role' => $account['role'],
                'brand_id' => $account['brand'] ? $brands[$account['brand']]->id : null,
            ]);
        }

        // 3. SKU作成ヘルパー（カラー定義の一元管理）
        $colors = [
            'blk' => ['ブラック', '#111111'],
            'wht' => ['ホワイト', '#F9FAFB'],
            'gry' => ['グレー', '#6B7280'],
            'chr' => ['チャコール', '#374151'],
            'nvy' => ['ネイビー', '#1E3A8A'],
            'olv' => ['オリーブ', '#4D5D53'],
            'khk' => ['カーキ', '#6B705C'],
            'beg' => ['ベージュ', '#D6C7B2'],
            'sge' => ['セージグリーン', '#6B8E78'],
            'tel' => ['ティール', '#0F766E'],
            'sky' => ['アイスブルー', '#38BDF8'],
            'red' => ['レッド', '#B91C1C'],
            'org' => ['オレンジ', '#F97316'],
            'pnk' => ['ダスティローズ', '#C08497'],
            'brn' => ['モカブラウン', '#6F4E37'],
        ];

        $sku = fn (string $code, string $colorKey, string $size, int $stock): array => [
            'sku_code' => $code,
            'color_name' => $colors[$colorKey][0],
            'color_code' => $colors[$colorKey][1],
            'size' => $size,
            'stock' => $stock,
        ];

        $model = fn (int $height, int $weight, string $bodyType, string $size, string $comment): array => [
            'height' => $height,
            'weight' => $weight,
            'body_type' => $bodyType,
            'size' => $size,
            'comment' => $comment,
        ];

        // 4. 商品・SKU登録（公開50点 + 非公開1点 = 全51点 / 142 SKU）
        // ※ 価格・在庫・モデル情報・一部仕様はシーダー用のサンプル値
        $items = [
            // =========================================================
            // VANQUISH FITNESS（10件）
            // =========================================================
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'VANQUISH Essentials Oversized T-Shirt', 'slug' => 'vq-essentials-oversized-tshirt',
                'price' => 5500, 'fitness_types' => ['training', 'hiit'],
                'description' => '肩を落としたワイドシルエットの定番オーバーサイズTシャツ。高重量トレーニングでも動きを邪魔しない柔らかさと厚みを両立。',
                'model_info' => $model(180, 82, '筋肉質', 'L', '胸囲110cmでLサイズが程よいリラックス感です。'),
                'skus' => [$sku('VQ-001-BLK-M', 'blk', 'M', 10), $sku('VQ-001-BLK-L', 'blk', 'L', 5), $sku('VQ-001-WHT-L', 'wht', 'L', 0)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'VANQUISH Triumph Oversized T-Shirt', 'slug' => 'vq-triumph-oversized-tshirt',
                'price' => 5980, 'fitness_types' => ['training'],
                'description' => 'ドロップショルダーと背面グラフィックが特徴のトレーニングTシャツ。ウォッシュ感のあるコットンブレンド生地を採用。',
                'model_info' => $model(178, 79, '筋肉質', 'L', '首元がしっかりしていて型崩れしにくい印象。'),
                'skus' => [$sku('VQ-002-CHR-M', 'chr', 'M', 7), $sku('VQ-002-CHR-L', 'chr', 'L', 6), $sku('VQ-002-BRN-XL', 'brn', 'XL', 3)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'VANQUISH Essentials Drop Armhole Tank', 'slug' => 'vq-essentials-drop-armhole-tank',
                'price' => 4200, 'fitness_types' => ['training'],
                'description' => '広背筋や肩のラインが引き立つ深めアームホールのタンクトップ。ベンチプレスやプル系種目の可動域をしっかり確保。',
                'model_info' => $model(176, 76, '筋肉質', 'M', 'タイトすぎず肩周りにゆとりがある作りです。'),
                'skus' => [$sku('VQ-003-BLK-M', 'blk', 'M', 8), $sku('VQ-003-BLK-L', 'blk', 'L', 4), $sku('VQ-003-OLV-L', 'olv', 'L', 5)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'VANQUISH Essentials Regular Fit Tank', 'slug' => 'vq-essentials-regular-fit-tank',
                'price' => 3900, 'fitness_types' => ['training', 'running'],
                'description' => 'シンプルなロゴ配置のレギュラーフィットタンク。単体でもインナーでも使いやすくジム通いの定番に最適。',
                'model_info' => $model(174, 70, '標準・引き締め', 'M', '普段通りのサイズ選びでちょうど良い丈感です。'),
                'skus' => [$sku('VQ-004-WHT-S', 'wht', 'S', 6), $sku('VQ-004-WHT-M', 'wht', 'M', 9), $sku('VQ-004-GRY-L', 'gry', 'L', 4)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'VANQUISH Essentials Tapered Bottoms', 'slug' => 'vq-essentials-tapered-bottoms',
                'price' => 8800, 'fitness_types' => ['training', 'running'],
                'description' => '足首に向かってタイトに絞った定番テーパードジョガー。ストレッチ混紡素材とジップポケットで脚トレ中も安心。',
                'model_info' => $model(179, 80, '筋肉質', 'L', '太ももが張っていても突っ張らず綺麗なラインが出ます。'),
                'skus' => [$sku('VQ-005-BLK-M', 'blk', 'M', 12), $sku('VQ-005-BLK-L', 'blk', 'L', 7), $sku('VQ-005-GRY-L', 'gry', 'L', 0)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'VANQUISH Core Heavyweight Sweatpants', 'slug' => 'vq-core-heavyweight-sweatpants',
                'price' => 9400, 'fitness_types' => ['training'],
                'description' => '厚手の裏起毛スウェットを使用したリラックスフィットパンツ。寒い季節のジム移動やアップ時に活躍します。',
                'model_info' => $model(182, 86, 'がっちり', 'L', 'ゆったり履けてシルエットが綺麗にまとまります。'),
                'skus' => [$sku('VQ-006-CHR-M', 'chr', 'M', 5), $sku('VQ-006-CHR-L', 'chr', 'L', 8), $sku('VQ-006-KHK-XL', 'khk', 'XL', 3)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'VANQUISH Essentials Jersey Shorts', 'slug' => 'vq-essentials-jersey-shorts',
                'price' => 5800, 'fitness_types' => ['training', 'hiit'],
                'description' => '膝上丈で足さばきが良いジャージショーツ。スクワットやランジ、HIITでも引っかかりにくい伸縮設計。',
                'model_info' => $model(177, 78, '筋肉質', 'M', 'ウエストゴムがしっかりしており動き回っても安定します。'),
                'skus' => [$sku('VQ-007-BLK-M', 'blk', 'M', 9), $sku('VQ-007-NVY-M', 'nvy', 'M', 6), $sku('VQ-007-NVY-L', 'nvy', 'L', 4)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'VANQUISH Essentials Oversized Hoodie', 'slug' => 'vq-essentials-oversized-hoodie',
                'price' => 11200, 'fitness_types' => ['training'],
                'description' => 'ボリューム感のあるフードとワイドボディが魅力の定番プルオーバー。ジムの行き帰りからタウンユースまで幅広く対応。',
                'model_info' => $model(180, 82, '筋肉質', 'L', '厚手Tシャツの上から着ても窮屈感ゼロでした。'),
                'skus' => [$sku('VQ-008-BLK-L', 'blk', 'L', 6), $sku('VQ-008-BRN-M', 'brn', 'M', 4), $sku('VQ-008-BEG-L', 'beg', 'L', 3)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'VANQUISH Essentials Zip Up Hoodie', 'slug' => 'vq-essentials-zip-up-hoodie',
                'price' => 11800, 'fitness_types' => ['training', 'running'],
                'description' => '体温調節しやすいフルジップ仕様のトレーニングフーディー。ウォームアップ時の羽織りものとして定番の1着。',
                'model_info' => $model(175, 73, '標準', 'M', 'すっきり着たいならジャストサイズで問題なし。'),
                'skus' => [$sku('VQ-009-GRY-M', 'gry', 'M', 5), $sku('VQ-009-GRY-L', 'gry', 'L', 7), $sku('VQ-009-BLK-XL', 'blk', 'XL', 2)],
            ],
            [
                'brand' => 'vanquish-fitness', 'category' => ProductCategory::Goods, 'is_published' => true,
                'name' => 'VANQUISH Classic Padded Lifting Straps', 'slug' => 'vq-padded-lifting-straps',
                'price' => 2800, 'fitness_types' => ['training'],
                'description' => '手首パッド付きのコットン製リフティングストラップ。デッドリフトやラットプルダウンの握力補助に。',
                'model_info' => null,
                'skus' => [$sku('VQ-010-BLK-FREE', 'blk', 'FREE', 18), $sku('VQ-010-RED-FREE', 'red', 'FREE', 7)],
            ],

            // =========================================================
            // AYBL（10件）
            // =========================================================
            [
                'brand' => 'aybl', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'AYBL Balance V2 Seamless Leggings', 'slug' => 'aybl-balance-v2-seamless-leggings',
                'price' => 7600, 'fitness_types' => ['training', 'yoga'],
                'description' => 'ソフトな肌触りと高い伸縮性を備えた人気シームレスレギンス。スクワットプルーフ設計で透けを気にせずトレに集中可能。',
                'model_info' => $model(163, 52, '標準・引き締め', 'S', 'ウエストバンドのホールド感が程よくずり落ちにくいです。'),
                'skus' => [$sku('AY-001-BLK-XS', 'blk', 'XS', 6), $sku('AY-001-BLK-S', 'blk', 'S', 12), $sku('AY-001-SGE-S', 'sge', 'S', 8)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'AYBL Empower Seamless Leggings', 'slug' => 'aybl-empower-seamless-leggings',
                'price' => 8200, 'fitness_types' => ['training', 'hiit'],
                'description' => 'ボディラインを立体的にサポートするハイウエスト設計のシームレスレギンス。強度の高い脚トレやHIITにもフィット。',
                'model_info' => $model(166, 55, '筋肉質・引き締め', 'S', 'しっかりした着圧で安心感があります。'),
                'skus' => [$sku('AY-002-CHR-S', 'chr', 'S', 10), $sku('AY-002-CHR-M', 'chr', 'M', 7), $sku('AY-002-PNK-S', 'pnk', 'S', 0)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'AYBL Empower Seamless Shorts', 'slug' => 'aybl-empower-seamless-shorts',
                'price' => 6200, 'fitness_types' => ['training', 'hiit'],
                'description' => '汗ばむ季節のワークアウトに最適なハイウエストショーツ。裾が丸まりにくいリブ編みを採用。',
                'model_info' => $model(161, 50, '標準', 'S', '股上深めで腹圧をかけたトレーニングでも安定します。'),
                'skus' => [$sku('AY-003-BLK-S', 'blk', 'S', 9), $sku('AY-003-BRN-S', 'brn', 'S', 5), $sku('AY-003-BRN-M', 'brn', 'M', 4)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Inner, 'is_published' => true,
                'name' => 'AYBL Balance V2 Seamless Sports Bra', 'slug' => 'aybl-balance-v2-sports-bra',
                'price' => 5400, 'fitness_types' => ['training', 'yoga'],
                'description' => '取り外し可能パッド付きのミディアムサポートスポーツブラ。背面のすっきりしたカットで肩甲骨の動きを妨げません。',
                'model_info' => $model(164, 53, '標準', 'S', '締め付けが強すぎず長時間の着用でも快適でした。'),
                'skus' => [$sku('AY-004-SGE-S', 'sge', 'S', 11), $sku('AY-004-PNK-S', 'pnk', 'S', 6), $sku('AY-004-BLK-M', 'blk', 'M', 9)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Inner, 'is_published' => true,
                'name' => 'AYBL Pulse Seamless Sports Bra', 'slug' => 'aybl-pulse-seamless-sports-bra',
                'price' => 5800, 'fitness_types' => ['hiit', 'running'],
                'description' => 'ジャンピング種目やランニングを意識した高ホールド設計のスポーツブラ。吸汗速乾性の高いニット生地を使用。',
                'model_info' => $model(167, 56, '引き締め', 'S', 'アンダーが安定していてHIITでもブレが少なかったです。'),
                'skus' => [$sku('AY-005-BLK-XS', 'blk', 'XS', 5), $sku('AY-005-BLK-S', 'blk', 'S', 8), $sku('AY-005-WHT-M', 'wht', 'M', 4)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'AYBL Empower Seamless Long Sleeve Crop Top', 'slug' => 'aybl-empower-ls-crop-top',
                'price' => 6400, 'fitness_types' => ['training', 'yoga'],
                'description' => 'サムホール付きで手の甲までカバーできるシームレスクロップトップ。ハイウエストレギンスと相性抜群。',
                'model_info' => $model(163, 52, '細身・引き締め', 'S', '袖口がぴったりして腕を動かしてもずり上がりません。'),
                'skus' => [$sku('AY-006-CHR-S', 'chr', 'S', 7), $sku('AY-006-BEG-S', 'beg', 'S', 6), $sku('AY-006-BLK-M', 'blk', 'M', 5)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'AYBL Essential Oversized T-Shirt', 'slug' => 'aybl-essential-oversized-tshirt',
                'price' => 4800, 'fitness_types' => ['training'],
                'description' => 'ヒップまで隠れる安心感のある丈のオーバーサイズTシャツ。レギンススタイルに合わせる定番の1枚。',
                'model_info' => $model(160, 49, '標準', 'S', 'かなりゆったりした作りなので普段サイズで十分です。'),
                'skus' => [$sku('AY-007-WHT-S', 'wht', 'S', 14), $sku('AY-007-WHT-M', 'wht', 'M', 10), $sku('AY-007-GRY-M', 'gry', 'M', 6)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'AYBL Essential Oversized Hoodie', 'slug' => 'aybl-essential-oversized-hoodie',
                'price' => 9200, 'fitness_types' => ['training'],
                'description' => '柔らかな裏起毛コットンを使用したリラックスフィットフーディー。ジム前後の体温調整や普段着に重宝。',
                'model_info' => $model(165, 54, '標準', 'M', 'ダボッと着たいときは1サイズ上がおすすめです。'),
                'skus' => [$sku('AY-008-BEG-S', 'beg', 'S', 5), $sku('AY-008-BRN-M', 'brn', 'M', 6), $sku('AY-008-BLK-M', 'blk', 'M', 8)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'AYBL Empower Seamless Zip Jacket', 'slug' => 'aybl-empower-seamless-zip-jacket',
                'price' => 8900, 'fitness_types' => ['training', 'running'],
                'description' => '身体に沿うシェイプラインと優れたストレッチ性を持つフルジップジャケット。軽量でウォームアップ中も快適。',
                'model_info' => $model(164, 53, '引き締め', 'S', 'フィット感が強めなので厚手インナー着用時はMが安心。'),
                'skus' => [$sku('AY-009-BLK-S', 'blk', 'S', 4), $sku('AY-009-SGE-M', 'sge', 'M', 5), $sku('AY-009-CHR-S', 'chr', 'S', 3)],
            ],
            [
                'brand' => 'aybl', 'category' => ProductCategory::Goods, 'is_published' => true,
                'name' => 'AYBL Essential Crew Socks 3 Pack', 'slug' => 'aybl-essential-crew-socks',
                'price' => 2600, 'fitness_types' => ['training', 'running'],
                'description' => '土踏まずのサポートリブと厚底クッションを備えたロゴ入りクルーソックス3足セット。',
                'model_info' => null,
                'skus' => [$sku('AY-010-WHT-FREE', 'wht', 'FREE', 25), $sku('AY-010-BLK-FREE', 'blk', 'FREE', 15)],
            ],

            // =========================================================
            // lululemon（10件）
            // =========================================================
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'lululemon ABC Jogger', 'slug' => 'lululemon-abc-jogger',
                'price' => 16800, 'fitness_types' => ['running', 'yoga', 'training'],
                'description' => '4方向ストレッチ素材で動きやすさとスマートな見た目を両立した定番ジョガーパンツ。',
                'model_info' => $model(172, 65, '標準・細身', 'M', '移動から軽めのジムトレまで1本でこなせます。'),
                'skus' => [$sku('LL-001-NVY-M', 'nvy', 'M', 8), $sku('LL-001-NVY-L', 'nvy', 'L', 12), $sku('LL-001-BLK-M', 'blk', 'M', 6)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'lululemon Align High-Rise Pant', 'slug' => 'lululemon-align-high-rise-pant',
                'price' => 13800, 'fitness_types' => ['yoga'],
                'description' => 'しっとり柔らかなNulu素材を採用した定番ハイライズヨガレギンス。無重力のような軽やかなフィット感。',
                'model_info' => $model(162, 50, '標準', 'S', 'ウエストが丸まりにくく長時間のポーズでも快適でした。'),
                'skus' => [$sku('LL-002-SGE-S', 'sge', 'S', 11), $sku('LL-002-SGE-M', 'sge', 'M', 6), $sku('LL-002-BLK-M', 'blk', 'M', 15)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'lululemon Wunder Train High-Rise Tight', 'slug' => 'lululemon-wunder-train-tight',
                'price' => 14800, 'fitness_types' => ['training', 'hiit'],
                'description' => '吸汗速乾に優れたEverlux素材を採用した高強度ワークアウト向けタイツ。内側ひも付きでズレを防止。',
                'model_info' => $model(165, 55, '引き締め', 'S', 'Alignよりホールド感が強く汗をかく種目にぴったり。'),
                'skus' => [$sku('LL-003-BLK-S', 'blk', 'S', 7), $sku('LL-003-BRN-S', 'brn', 'S', 5), $sku('LL-003-NVY-M', 'nvy', 'M', 9)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'lululemon Pace Breaker Linerless Short', 'slug' => 'lululemon-pace-breaker-short',
                'price' => 9000, 'fitness_types' => ['running', 'training'],
                'description' => '軽量で撥水性のあるSwift素材を使用したライナーレスショーツ。ランニングからウェイトトレまで万能に対応。',
                'model_info' => $model(176, 70, '標準', 'M', '薄手で乾きやすく夏のトレーニングで重宝します。'),
                'skus' => [$sku('LL-004-BLK-M', 'blk', 'M', 10), $sku('LL-004-GRY-L', 'gry', 'L', 6), $sku('LL-004-OLV-M', 'olv', 'M', 4)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'lululemon Metal Vent Tech Short-Sleeve Shirt', 'slug' => 'lululemon-metal-vent-tech-ss',
                'price' => 10000, 'fitness_types' => ['running', 'training', 'hiit'],
                'description' => '脇下や背面に縫い目のないシームレス構造を採用。擦れを抑え、高い通気性で長時間の運動でも快適。',
                'model_info' => $model(175, 69, '細身・引き締め', 'M', '肩周りの引っかかりがなくランニング中も軽快です。'),
                'skus' => [$sku('LL-005-SKY-M', 'sky', 'M', 8), $sku('LL-005-BLK-M', 'blk', 'M', 11), $sku('LL-005-WHT-L', 'wht', 'L', 0)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'lululemon Align Tank Top', 'slug' => 'lululemon-align-tank-top',
                'price' => 9000, 'fitness_types' => ['yoga'],
                'description' => 'ブラカップ内蔵で1枚で着られるヨガタンクトップ。滑らかな肌触りでヨガやピラティスの定番人気アイテム。',
                'model_info' => $model(160, 48, '細身', 'S', 'フィット感が綺麗で動きの大きなポーズでも安心。'),
                'skus' => [$sku('LL-006-WHT-S', 'wht', 'S', 9), $sku('LL-006-PNK-S', 'pnk', 'S', 7), $sku('LL-006-BLK-M', 'blk', 'M', 10)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'lululemon Define Jacket', 'slug' => 'lululemon-define-jacket',
                'price' => 16800, 'fitness_types' => ['yoga', 'running'],
                'description' => '身体のラインに沿う立体カットと優れた伸縮性を持つ定番フルジップジャケット。スタジオの行き帰りに最適。',
                'model_info' => $model(165, 54, '細身', 'M', 'ぴったりフィットする作りなのでゆったり着るなら1サイズアップ推奨。'),
                'skus' => [$sku('LL-007-BEG-S', 'beg', 'S', 4), $sku('LL-007-BLK-M', 'blk', 'M', 8), $sku('LL-007-TEL-S', 'tel', 'S', 5)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'lululemon Scuba Oversized Half-Zip Hoodie', 'slug' => 'lululemon-scuba-oversized-half-zip',
                'price' => 17800, 'fitness_types' => ['yoga'],
                'description' => 'ふんわりとした厚手コットンブレンド生地のハーフジップフーディー。リラックスタイムや移動着として人気。',
                'model_info' => $model(163, 52, '標準', 'S', '広めの身幅と短め丈でスタイル良く着られます。'),
                'skus' => [$sku('LL-008-GRY-S', 'gry', 'S', 6), $sku('LL-008-BRN-M', 'brn', 'M', 3), $sku('LL-008-BEG-M', 'beg', 'M', 7)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Goods, 'is_published' => true,
                'name' => 'lululemon Everywhere Belt Bag 1L', 'slug' => 'lululemon-everywhere-belt-bag',
                'price' => 5800, 'fitness_types' => ['running', 'yoga'],
                'description' => 'スマホ・鍵・カードケースが収まる撥水仕様の1Lベルトバッグ。スタジオ移動やウォーキングに便利。',
                'model_info' => null,
                'skus' => [$sku('LL-009-BLK-FREE', 'blk', 'FREE', 14), $sku('LL-009-BEG-FREE', 'beg', 'FREE', 9)],
            ],
            [
                'brand' => 'lululemon', 'category' => ProductCategory::Goods, 'is_published' => true,
                'name' => 'lululemon The Mat 5mm', 'slug' => 'lululemon-the-mat-5mm',
                'price' => 11800, 'fitness_types' => ['yoga'],
                'description' => '汗をかいても滑りにくいグリップ面とクッション性を備えた5mm厚の定番ヨガマット。',
                'model_info' => null,
                'skus' => [$sku('LL-010-GRY-FREE', 'gry', 'FREE', 20), $sku('LL-010-TEL-FREE', 'tel', 'FREE', 0)],
            ],

            // =========================================================
            // Nike（10件）
            // =========================================================
            [
                'brand' => 'nike', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'Nike Windrunner Running Jacket', 'slug' => 'nike-windrunner-jacket',
                'price' => 14300, 'fitness_types' => ['running', 'hiit'],
                'description' => '象徴的なシェブロンデザインと撥水・軽量シェルを採用したランニングジャケット。パッカブル仕様で携帯に便利。',
                'model_info' => $model(176, 68, '細身・引き締め', 'M', '薄手シャツの上から羽織ってジャストサイズ。'),
                'skus' => [$sku('NK-001-BLK-M', 'blk', 'M', 7), $sku('NK-001-BLK-L', 'blk', 'L', 5), $sku('NK-001-SKY-M', 'sky', 'M', 10)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'Nike Club Fleece Pullover Hoodie', 'slug' => 'nike-club-fleece-hoodie',
                'price' => 8800, 'fitness_types' => ['training'],
                'description' => '滑らかな表面と柔らかな起毛裏地を備えた定番プルオーバーパーカー。ジムの行き帰りから日常使いまで万能。',
                'model_info' => $model(175, 72, '標準', 'M', 'ベーシックなサイズ感で重ね着もしやすいです。'),
                'skus' => [$sku('NK-002-GRY-M', 'gry', 'M', 12), $sku('NK-002-GRY-L', 'gry', 'L', 9), $sku('NK-002-BLK-XL', 'blk', 'XL', 4)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'Nike Dri-FIT Legend T-Shirt', 'slug' => 'nike-dri-fit-legend-tee',
                'price' => 3850, 'fitness_types' => ['running', 'training', 'hiit'],
                'description' => '速乾性を高めるDri-FITテクノロジーと防臭加工を備えた万能トレーニングTシャツ。',
                'model_info' => $model(170, 64, '標準', 'M', '軽くてサラッとした肌触りで汗をかく日に重宝します。'),
                'skus' => [$sku('NK-003-WHT-S', 'wht', 'S', 9), $sku('NK-003-WHT-M', 'wht', 'M', 14), $sku('NK-003-ORG-L', 'org', 'L', 3)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'Nike Dri-FIT Miler Running Top', 'slug' => 'nike-dri-fit-miler-top',
                'price' => 4950, 'fitness_types' => ['running'],
                'description' => '通気性の高い軽量メッシュ素材と再帰反射パーツを備えたロードランニング定番トップス。',
                'model_info' => $model(172, 62, '細身', 'M', '風通しが良く長距離走でもベタつきにくいです。'),
                'skus' => [$sku('NK-004-SKY-S', 'sky', 'S', 7), $sku('NK-004-SKY-M', 'sky', 'M', 10), $sku('NK-004-BLK-L', 'blk', 'L', 6)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'Nike Stride Running Shorts', 'slug' => 'nike-stride-running-shorts',
                'price' => 6050, 'fitness_types' => ['running'],
                'description' => '足運びの自由度を重視した軽量ランニングショーツ。背面ジップポケット付きでスマホの収納にも対応。',
                'model_info' => $model(173, 63, '標準', 'M', '軽快な丈感でインターバル走やロング走に最適です。'),
                'skus' => [$sku('NK-005-BLK-S', 'blk', 'S', 6), $sku('NK-005-BLK-M', 'blk', 'M', 10), $sku('NK-005-NVY-L', 'nvy', 'L', 5)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'Nike Challenger Dri-FIT Running Pants', 'slug' => 'nike-challenger-running-pants',
                'price' => 8250, 'fitness_types' => ['running', 'training'],
                'description' => 'シューズを履いたまま着脱できる裾ジッパー付きのウーブンパンツ。春秋のトレーニングに最適。',
                'model_info' => $model(177, 70, '標準', 'M', '細身すぎないテーパードで足運びがスムーズです。'),
                'skus' => [$sku('NK-006-BLK-M', 'blk', 'M', 8), $sku('NK-006-CHR-L', 'chr', 'L', 6)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'Nike Tech Fleece Joggers', 'slug' => 'nike-tech-fleece-joggers',
                'price' => 15950, 'fitness_types' => ['training'],
                'description' => '軽さと保温性を兼ね備えたTech Fleece素材のアイコン的ジョガーパンツ。ジップポケットを完備。',
                'model_info' => $model(178, 74, '標準・引き締め', 'M', '膝下がシャープに見えるシルエットで普段履きにも優秀。'),
                'skus' => [$sku('NK-007-GRY-M', 'gry', 'M', 5), $sku('NK-007-BLK-M', 'blk', 'M', 9), $sku('NK-007-BLK-L', 'blk', 'L', 0)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Inner, 'is_published' => true,
                'name' => 'Nike Pro Dri-FIT Tight Long-Sleeve Top', 'slug' => 'nike-pro-dri-fit-ls-top',
                'price' => 5280, 'fitness_types' => ['running', 'training', 'hiit'],
                'description' => '身体にぴったり沿う伸縮メッシュ構造のベースレイヤー。単体でもインナーとしても活躍します。',
                'model_info' => $model(177, 72, '標準', 'L', 'タイトフィット設計のため、ゆとりが欲しい方は1サイズ上がおすすめ。'),
                'skus' => [$sku('NK-008-BLK-M', 'blk', 'M', 12), $sku('NK-008-BLK-L', 'blk', 'L', 8), $sku('NK-008-NVY-L', 'nvy', 'L', 4)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Inner, 'is_published' => true,
                'name' => 'Nike Pro Dri-FIT Tight Shorts', 'slug' => 'nike-pro-dri-fit-tight-shorts',
                'price' => 4180, 'fitness_types' => ['training', 'hiit', 'combat'],
                'description' => '伸縮性の高い幅広ウエストバンドを備えたインナータイツ。ショーツとの重ね着や脚トレ日の定番。',
                'model_info' => $model(176, 75, '筋肉質', 'M', 'ほど良い圧で太ももの揺れを抑えてくれます。'),
                'skus' => [$sku('NK-009-BLK-M', 'blk', 'M', 11), $sku('NK-009-WHT-M', 'wht', 'M', 7), $sku('NK-009-GRY-L', 'gry', 'L', 5)],
            ],
            [
                'brand' => 'nike', 'category' => ProductCategory::Goods, 'is_published' => true,
                'name' => 'Nike Everyday Cushioned Training Socks', 'slug' => 'nike-everyday-cushioned-socks',
                'price' => 2200, 'fitness_types' => ['training', 'running'],
                'description' => '厚手のテリー素材ソールが衝撃を吸収するトレーニングソックス3足組。吸汗速乾糸を使用。',
                'model_info' => null,
                'skus' => [$sku('NK-010-WHT-M', 'wht', 'M', 30), $sku('NK-010-BLK-L', 'blk', 'L', 22)],
            ],

            // =========================================================
            // Venum（公開10件 + 非公開1件）
            // =========================================================
            [
                'brand' => 'venum', 'category' => ProductCategory::Inner, 'is_published' => true,
                'name' => 'Venum G-Fit Air Long Sleeve Rashguard', 'slug' => 'venum-g-fit-air-rashguard',
                'price' => 7920, 'fitness_types' => ['combat', 'hiit', 'training'],
                'description' => '通気性の高いメッシュパネルと強化縫製を組み合わせた長袖ラッシュガード。グラップリングやサーキットトレの擦れ対策に。',
                'model_info' => $model(174, 75, 'がっちり', 'L', '強めの着圧です。動きの多い練習でもずり上がりにくいです。'),
                'skus' => [$sku('VN-001-BLK-M', 'blk', 'M', 9), $sku('VN-001-BLK-L', 'blk', 'L', 6), $sku('VN-001-RED-L', 'red', 'L', 2)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Inner, 'is_published' => true,
                'name' => 'Venum G-Fit Air Spats', 'slug' => 'venum-g-fit-air-spats',
                'price' => 6930, 'fitness_types' => ['combat', 'training', 'running'],
                'description' => '下半身を適度に加圧しつつ摩擦ダメージを軽減するコンプレッションスパッツ。ファイトショーツとの重ね着にも対応。',
                'model_info' => $model(179, 81, '筋肉質', 'L', '膝を深く曲げてもウエストが下がりにくいフィット感。'),
                'skus' => [$sku('VN-002-BLK-M', 'blk', 'M', 13), $sku('VN-002-BLK-L', 'blk', 'L', 0), $sku('VN-002-GRY-XL', 'gry', 'XL', 5)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Inner, 'is_published' => true,
                'name' => 'Venum Electron 3.0 Short Sleeve Rashguard', 'slug' => 'venum-electron-3-ss-rashguard',
                'price' => 7480, 'fitness_types' => ['combat', 'training'],
                'description' => 'ブラッシュカモ柄と速乾性コンプレッション生地を組み合わせた半袖ラッシュガード。補強ステッチで耐久性も確保。',
                'model_info' => $model(175, 76, 'がっちり', 'L', '肩幅が広い場合は1サイズ上を選ぶと快適に着られます。'),
                'skus' => [$sku('VN-003-NVY-M', 'nvy', 'M', 7), $sku('VN-003-KHK-L', 'khk', 'L', 6), $sku('VN-003-BLK-L', 'blk', 'L', 8)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'Venum Classic Fightshorts', 'slug' => 'venum-classic-fightshorts',
                'price' => 7590, 'fitness_types' => ['combat', 'hiit'],
                'description' => '軽量で引き裂きに強い生地とサイドスリットを採用した定番ファイトショーツ。キックや深いランジでも可動域を確保。',
                'model_info' => $model(176, 77, 'がっちり', 'M', 'ポケットなし仕様で対人トレーニング時も安心です。'),
                'skus' => [$sku('VN-004-BLK-M', 'blk', 'M', 7), $sku('VN-004-KHK-L', 'khk', 'L', 4), $sku('VN-004-NVY-L', 'nvy', 'L', 5)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'Venum Light 5.0 Fightshorts', 'slug' => 'venum-light-5-fightshorts',
                'price' => 8470, 'fitness_types' => ['combat', 'hiit'],
                'description' => 'ストレッチインサートと面ファスナー開閉を備えた軽量ショーツ。激しいステップや高強度サーキットに対応。',
                'model_info' => $model(173, 71, '筋肉質', 'M', '軽量で張り付きにくく蹴り出しがスムーズです。'),
                'skus' => [$sku('VN-005-RED-M', 'red', 'M', 6), $sku('VN-005-BLK-M', 'blk', 'M', 9), $sku('VN-005-BLK-L', 'blk', 'L', 3)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Bottoms, 'is_published' => true,
                'name' => 'Venum Contender 5.0 Jogger Pants', 'slug' => 'venum-contender-5-jogger',
                'price' => 9680, 'fitness_types' => ['combat', 'training'],
                'description' => '適度なストレッチと厚みを備えたスウェットジョガー。ウォーミングアップから移動着までタフに使えます。',
                'model_info' => $model(178, 79, 'がっちり', 'L', 'ふくらはぎ部分が程よくテーパードしています。'),
                'skus' => [$sku('VN-006-CHR-M', 'chr', 'M', 8), $sku('VN-006-BLK-L', 'blk', 'L', 10)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Tops, 'is_published' => true,
                'name' => 'Venum Giant T-Shirt', 'slug' => 'venum-giant-tshirt',
                'price' => 4620, 'fitness_types' => ['combat', 'training'],
                'description' => 'フロントに象徴的なビッグロゴを配したコットンTシャツ。アスレチックフィットで上半身をすっきり演出。',
                'model_info' => $model(177, 78, '筋肉質', 'L', 'タイトめなのでオーバーサイズが好みならXLがおすすめ。'),
                'skus' => [$sku('VN-007-BLK-M', 'blk', 'M', 10), $sku('VN-007-WHT-L', 'wht', 'L', 7), $sku('VN-007-OLV-XL', 'olv', 'XL', 4)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Outer, 'is_published' => true,
                'name' => 'Venum Classic Hoodie', 'slug' => 'venum-classic-hoodie',
                'price' => 11000, 'fitness_types' => ['combat', 'training'],
                'description' => '肌触りの良い裏起毛コットンブレンドを採用したクラシックフーディー。ジム移動時の保温着に最適。',
                'model_info' => $model(180, 83, 'がっちり', 'L', '肩幅と胸周りにゆとりのある着心地でした。'),
                'skus' => [$sku('VN-008-BLK-M', 'blk', 'M', 6), $sku('VN-008-GRY-L', 'gry', 'L', 5), $sku('VN-008-CHR-XL', 'chr', 'XL', 2)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Goods, 'is_published' => true,
                'name' => 'Venum Evo 2 Trainer Backpack', 'slug' => 'venum-evo-2-backpack',
                'price' => 12980, 'fitness_types' => ['combat', 'training'],
                'description' => 'グローブやシューズ、着替えを分けて収納できる大容量スポーツバックパック。通気メッシュコンパートメント付き。',
                'model_info' => null,
                'skus' => [$sku('VN-009-BLK-FREE', 'blk', 'FREE', 8), $sku('VN-009-KHK-FREE', 'khk', 'FREE', 4)],
            ],
            [
                'brand' => 'venum', 'category' => ProductCategory::Goods, 'is_published' => true,
                'name' => 'Venum Kontact Gel Handwraps', 'slug' => 'venum-kontact-gel-handwraps',
                'price' => 3300, 'fitness_types' => ['combat', 'hiit'],
                'description' => '装着の手間を省きつつナックルをジェルで保護するインナーグローブ型バンテージ。サンドバッグ打ちに便利。',
                'model_info' => null,
                'skus' => [$sku('VN-010-BLK-FREE', 'blk', 'FREE', 15), $sku('VN-010-RED-FREE', 'red', 'FREE', 9)],
            ],
            // 非公開テスト用（トップには出ず、venum@example.com の管理画面にのみ表示）
            [
                'brand' => 'venum', 'category' => ProductCategory::Outer, 'is_published' => false,
                'name' => '【発売前テスト】Venum Challenger Track Jacket', 'slug' => 'venum-challenger-track-jacket-draft',
                'price' => 12100, 'fitness_types' => ['combat', 'training'],
                'description' => '非公開状態の確認用ダミー商品です。',
                'model_info' => null,
                'skus' => [$sku('VN-011-BLK-L', 'blk', 'L', 3)],
            ],
        ];

        $disk = Storage::disk('public');

        // 再実行時の古いシード画像だけ削除（手動アップロード画像は残す）
        foreach ($disk->files('products') as $file) {
            if (str_starts_with(basename($file), 'seed-') && str_ends_with($file, '.svg')) {
                $disk->delete($file);
            }
        }

        foreach ($items as $item) {
            $skus = $item['skus'];
            $brand = $brands[$item['brand']];
            unset($item['skus'], $item['brand']);

            $imagePath = "products/seed-{$item['slug']}.svg";
            $skuColors = collect($skus)->pluck('color_code')->unique()->values()->all();

            $svg = $this->generateDummySvg(
                brandName: $brand->name,
                brandSlug: $brand->slug,
                productName: $item['name'],
                categoryLabel: strtoupper($item['category']->value),
                price: $item['price'],
                skuColors: $skuColors,
                isPublished: $item['is_published'],
            );

            $disk->put($imagePath, $svg);

            $product = Product::create([
                ...$item,
                'brand_id' => $brand->id,
                'image_path' => $imagePath,
            ]);

            $product->skus()->createMany($skus);
        }
    }

    /**
     * ブランド別の配色・商品名・SKUカラードット入りのシンプルなSVG画像を生成する
     */
    private function generateDummySvg(
        string $brandName,
        string $brandSlug,
        string $productName,
        string $categoryLabel,
        int $price,
        array $skuColors,
        bool $isPublished,
    ): string {
        $themes = [
            'vanquish-fitness' => ['#18181B', '#27272A', '#E4E4E7'],
            'aybl' => ['#3D4842', '#262E2A', '#D6C7B2'],
            'lululemon' => ['#2F3E3B', '#1C2624', '#C97B63'],
            'nike' => ['#0F172A', '#1E293B', '#F97316'],
            'venum' => ['#111111', '#261414', '#DC2626'],
        ];

        [$bgStart, $bgEnd, $accent] = $themes[$brandSlug] ?? ['#1F2937', '#111827', '#6366F1'];

        $escape = fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $safeBrand = $escape($brandName);
        $safeCategory = $escape($categoryLabel);
        $safePrice = $escape('¥'.number_format($price));

        // 商品名を最大3行に折り返し
        $lines = $this->wrapSvgText($productName, maxWidth: 22, maxLines: 3);
        $lineHeight = 52;
        $startY = 400 - ((count($lines) - 1) * $lineHeight) / 2;

        $titleSvg = '';
        foreach ($lines as $i => $line) {
            $y = $startY + ($i * $lineHeight);
            $safeLine = $escape($line);
            $titleSvg .= sprintf(
                '    <text x="76" y="%s" fill="#FFFFFF" font-family="system-ui, -apple-system, sans-serif" font-size="36" font-weight="700">%s</text>'."\n",
                $y,
                $safeLine,
            );
        }

        // SKUカラー見本ドット（右下に最大5色表示）
        $dotsSvg = '';
        $displayColors = array_slice($skuColors, 0, 5);
        $total = count($displayColors);
        foreach ($displayColors as $i => $colorCode) {
            $cx = 724 - (($total - 1 - $i) * 34);
            $safeColor = $escape($colorCode);
            $dotsSvg .= sprintf(
                '    <circle cx="%d" cy="688" r="11" fill="%s" stroke="rgba(255,255,255,0.45)" stroke-width="2" />'."\n",
                $cx,
                $safeColor,
            );
        }

        // 非公開テスト用商品のバッジ
        $draftBadge = $isPublished
            ? ''
            : '    <rect x="614" y="132" width="110" height="32" rx="6" fill="#F59E0B" />'."\n"
              .'    <text x="669" y="153" text-anchor="middle" fill="#111827" font-family="system-ui, sans-serif" font-size="14" font-weight="800" letter-spacing="1">DRAFT</text>'."\n";

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 800" width="800" height="800">
            <defs>
                <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="{$bgStart}" />
                    <stop offset="100%" stop-color="{$bgEnd}" />
                </linearGradient>
            </defs>
            <rect width="800" height="800" fill="url(#bg)" />
            <rect x="36" y="36" width="728" height="728" rx="18" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="2" />
            <rect x="76" y="84" width="44" height="5" rx="2.5" fill="{$accent}" />
            <text x="76" y="136" fill="rgba(255,255,255,0.85)" font-family="system-ui, -apple-system, sans-serif" font-size="22" font-weight="700" letter-spacing="2.5">{$safeBrand}</text>
            <text x="724" y="102" text-anchor="end" fill="{$accent}" font-family="system-ui, -apple-system, sans-serif" font-size="16" font-weight="700" letter-spacing="2">{$safeCategory}</text>
        {$draftBadge}{$titleSvg}    <line x1="76" y1="636" x2="724" y2="636" stroke="rgba(255,255,255,0.14)" stroke-width="2" />
            <text x="76" y="698" fill="rgba(255,255,255,0.9)" font-family="system-ui, -apple-system, sans-serif" font-size="30" font-weight="600">{$safePrice}</text>
        {$dotsSvg}</svg>
        SVG;
    }

    /**
     * 全角を幅2・半角を幅1として商品名を行単位に折り返す
     */
    private function wrapSvgText(string $text, int $maxWidth = 22, int $maxLines = 3): array
    {
        $lines = [];
        $current = '';
        $tokens = preg_split('/(\s+)/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($tokens as $token) {
            if (ctype_space($token)) {
                if ($current !== '') {
                    $current .= ' ';
                }

                continue;
            }

            if (mb_strwidth($current.$token, 'UTF-8') <= $maxWidth) {
                $current .= $token;

                continue;
            }

            if (trim($current) !== '') {
                $lines[] = trim($current);
                $current = '';
            }

            // 1語自体が長い場合（日本語の連続など）は文字単位で折り返す
            if (mb_strwidth($token, 'UTF-8') > $maxWidth) {
                foreach (mb_str_split($token, 1, 'UTF-8') as $char) {
                    if (mb_strwidth($current.$char, 'UTF-8') > $maxWidth) {
                        $lines[] = trim($current);
                        $current = $char;
                    } else {
                        $current .= $char;
                    }
                }
            } else {
                $current = $token;
            }
        }

        if (trim($current) !== '') {
            $lines[] = trim($current);
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $last = rtrim($lines[$maxLines - 1], ' .…');
            $lines[$maxLines - 1] = mb_strimwidth($last, 0, $maxWidth - 2, '', 'UTF-8').'…';
        }

        return $lines;
    }
}
