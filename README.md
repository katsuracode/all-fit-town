# ALL FIT TOWN

フィットネス特化型のマルチブランドECサイト（ZOZOTOWN風セレクトショップ）のポートフォリオです。  
複数のブランド担当者がログインして自社商品・SKU在庫・売上を管理でき、一般購入者はブランド・カテゴリ・フィットネス種目による絞り込み検索やモデル着用情報を参考に、Stripe Checkout（テスト環境）で購入まで行えます。

---

## 主な機能

### 一般購入者・ゲスト

- **商品一覧・絞り込み検索**：キーワード（商品名・説明文・ブランド名を大文字小文字区別なしで横断検索）、ブランド、カテゴリ、フィットネス種目（`training` / `running` / `yoga` / `hiit` / `combat`）の複合絞り込み・ページネーション（12件/ページ）
- **商品詳細**：ブランド別SVGダミー画像、着用モデル参考情報（身長・体重・体型・着用サイズ・コメント）、カラー×サイズ（SKU）別在庫表示、残在庫数に応じた数量プルダウン
- **ショッピングカート**：認証ユーザー単位の追加・数量変更・削除、在庫超過チェック、ヘッダーの件数バッジ
- **注文・決済・メール通知**：配送先入力、Stripe Checkout（テスト環境）決済、注文確定時の `OrderCompleted` Markdownメール送信（Mailpitで確認）、キャンセル時の在庫自動復元
- **注文履歴・詳細**：購入スナップショット（購入時点の商品名・カラー・サイズ・単価）の保存、本人以外の閲覧遮断

### ブランド担当者（`brand_manager`）

- **売上・注文ダッシュボード**（`/brand/dashboard`）：`order_items.brand_id` で自社分に分離した累計売上・今月売上・販売点数・注文件数（`paid` / `shipped` のみ集計）、商品別売上TOP5、注文月・ステータス絞り込み付き明細一覧
- **商品・SKU管理 CRUD**（`/brand/products`）：画像アップロード、Alpine.jsによるSKU行の動的追加・編集・削除、公開/非公開切替、論理削除（`SoftDeletes`）

### 認可・権限管理

- 単一の `users` テーブルに `role`（`UserRole` Enum：`customer` / `brand_manager` / `admin`）と `brand_id` を保持
- `EnsureRole` ミドルウェアによるルート制限と、`ProductPolicy` / `CartItemPolicy` / `OrderPolicy` によるリソース単位のアクセス制御

---

## 技術スタック

| 領域             | 技術                                                                                 |
| :--------------- | :----------------------------------------------------------------------------------- |
| Backend          | PHP 8.5+ / Laravel 13.x                                                              |
| Frontend         | Blade / Tailwind CSS / Alpine.js（Vite）                                             |
| Database / Infra | PostgreSQL（`pgsql`） / Docker（Laravel Sail・WSL2） / Adminer / Mailpit             |
| Auth / Payment   | Laravel Breeze（Blade + Alpine） / Stripe Checkout（`stripe/stripe-php` テスト環境） |
| Testing          | Pest（Featureテスト）                                                                |

---

## 設計上の工夫

- **スリムな7テーブル設計とPostgreSQL `jsonb` の活用**  
  中間テーブルを乱立させず、`products.fitness_types` と `products.model_info` を `jsonb` カラムで保持し、`whereJsonContains` による種目絞り込みと管理フォームのシンプルさを両立しています。
- **排他ロックとデッドロック防止**  
  注文作成時は `DB::transaction()` 内で `cart_items` と対象 `product_skus` を **ID昇順** で `lockForUpdate()` して在庫減算し、合計金額もフォーム送信値を使わずサーバー側で再計算しています。
- **外部I/Oのトランザクション分離**  
  Stripe Checkoutセッション作成と `OrderCompleted` メール送信はトランザクション確定後に実行し、DBロックの長期保持とロールバック時の誤送信を防いでいます。
- **注文スナップショットとマルチブランドデータ分離**  
  `order_items` に購入時の商品名・カラー・サイズ・単価・`brand_id` を固定保存し、`product_sku_id` を `nullOnDelete` にすることで、商品改廃後も過去の注文履歴やブランド別売上集計が壊れない構成にしています。プライバシー配慮として、ブランド側には購入者のメールアドレス・住所を表示しません。
- **PostgreSQL固有の挙動への対応**  
  `whereLike(..., caseSensitive: false)`（内部的に `ILIKE` 変換）による大文字・小文字を区別しない検索や、厳格な `GROUP BY` 制約を満たす商品別売上集計を実装しています。

---

## データベース構成（7テーブル）

| テーブル       | 役割                         | 主なカラム                                                                                                                                     |
| :------------- | :--------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------- |
| `brands`       | 出店ブランド                 | `name`, `slug`, `description`, `logo_path`                                                                                                     |
| `users`        | ユーザー・権限               | 既存認証カラム ＋ `role`, `brand_id` (nullable)                                                                                                |
| `products`     | 商品・属性・モデル情報       | `brand_id`, `category`, `name`, `slug`, `price`, `image_path`, `fitness_types` (`jsonb`), `model_info` (`jsonb`), `is_published`, `deleted_at` |
| `product_skus` | カラー×サイズ別在庫          | `product_id`, `sku_code`, `color_name`, `color_code`, `size`, `stock`                                                                          |
| `cart_items`   | カート                       | `user_id`, `product_sku_id`, `quantity`                                                                                                        |
| `orders`       | 注文ヘッダ                   | `order_number`, `user_id`, `status`, `total_amount`, `shipping_*`, `stripe_payment_intent_id`                                                  |
| `order_items`  | 注文明細（スナップショット） | `order_id`, `product_sku_id` (nullable), `brand_id`, `product_name`, `color_name`, `size`, `unit_price`, `quantity`                            |

```mermaid
erDiagram
    brands ||--o{ users : "has"
    brands ||--o{ products : "has"
    brands ||--o{ order_items : "tracks"
    products ||--o{ product_skus : "has"
    users ||--o{ cart_items : "has"
    product_skus ||--o{ cart_items : "in"
    users ||--o{ orders : "places"
    orders ||--o{ order_items : "contains"
    product_skus |o--o{ order_items : "referenced"
```

---

## 主な画面・ルーティング

| URL                                  | 用途                             | アクセス権限                |
| :----------------------------------- | :------------------------------- | :-------------------------- |
| `/`                                  | 商品一覧・絞り込み検索           | 全員                        |
| `/products/{product:slug}`           | 商品詳細・SKU選択・カート追加    | 全員（追加はログイン必須）  |
| `/cart`                              | カート一覧・数量変更・削除       | ログイン必須                |
| `/orders/create`                     | 配送先入力・Stripe決済開始       | ログイン必須                |
| `/orders` / `/orders/{order_number}` | 注文履歴・詳細                   | 購入者本人のみ              |
| `/brand/dashboard`                   | ブランド別売上集計・注文明細一覧 | `brand_manager`             |
| `/brand/products`                    | 自社商品・SKU管理 CRUD           | `brand_manager`（自社のみ） |

---

## ローカル環境構築手順（WSL2 + Docker / Laravel Sail）

```bash
git clone [https://github.com/katsuracode/all-fit-town.git](https://github.com/katsuracode/all-fit-town.git)
cd all-fit-town
cp .env.example .env

# Composerパッケージをインストール（ローカルPHP不要）
docker run --rm -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" -w /var/www/html \
  composer:latest composer install --ignore-platform-reqs

# Sailコンテナ起動（pgsql / mailpit / adminer）
./vendor/bin/sail up -d

# アプリ初期設定・マイグレーション・シーダー（全51商品のSVGダミー画像も自動生成）
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan migrate --seed

# フロントエンドビルド
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

### `.env` で確認・設定する項目

Stripe Checkout（テスト環境）と Mailpit を使うため、以下を設定したあとに `./vendor/bin/sail artisan config:clear` を実行してください。

```env
APP_NAME="ALL FIT TOWN"
APP_URL=http://localhost

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS="noreply@all-fit-town.example"
MAIL_FROM_NAME="${APP_NAME}"

STRIPE_KEY=
STRIPE_SECRET=
```

### アクセスURL

- **アプリケーション**：`http://localhost`
- **Adminer（DB管理UI）**：`http://localhost:8080`（システム: `PostgreSQL` / サーバ: `pgsql` / ユーザ: `sail` / パスワード: `password` / DB: `laravel`）
- **Mailpit（メール確認UI）**：`http://localhost:8025`

---

## テスト用アカウント（パスワードは全て `password`）

| ロール                             | メールアドレス          | 備考                                 |
| :--------------------------------- | :---------------------- | :----------------------------------- |
| 一般購入者                         | `customer@example.com`  | 検索・カート・決済・注文履歴の確認用 |
| ブランド担当者（VANQUISH FITNESS） | `vanquish@example.com`  | 公開10商品                           |
| ブランド担当者（AYBL）             | `aybl@example.com`      | 公開10商品                           |
| ブランド担当者（lululemon）        | `lululemon@example.com` | 公開10商品                           |
| ブランド担当者（Nike）             | `nike@example.com`      | 公開10商品                           |
| ブランド担当者（Venum）            | `venum@example.com`     | 公開10商品 ＋ 非公開テスト1商品      |
| 運営管理者                         | `admin@example.com`     | ロール拡張用（管理UIは今後追加予定） |

※ Stripeテスト決済画面ではカード番号 `4242 4242 4242 4242`（有効期限は未来の任意年月、CVCは任意3桁）で決済完了を確認できます。

---

## 自動テスト（Pest）

```bash
./vendor/bin/sail artisan test
```

主なFeatureテスト：

- `tests/Feature/BrandDashboardTest.php`：複数ブランド混在注文時の自社売上・明細分離、キャンセル除外、一般ユーザーの403
- `tests/Feature/OrderCheckoutTest.php`：`Pending` 作成と在庫仮確保、Stripe決済完了時の `Paid` 確定＆`OrderCompleted` メール送信（`Mail::fake`）、キャンセル時の在庫復元、在庫不足ロールバック
- `tests/Feature/ProductAuthorizationTest.php`：他社ブランド商品の編集・更新・削除403
- `tests/Feature/OrderAuthorizationTest.php`：他人の注文詳細403（別ユーザー・ブランド担当者・管理者）および未ログイン時のリダイレクト

---

## デモデータに関する注記

シーダー内のブランド名（VANQUISH FITNESS / AYBL / lululemon / Nike / Venum）および一部商品名は、実在の定番シリーズを参考にした開発・デモ用のサンプルデータです。各ブランド公式とは一切関係なく、価格・在庫数・着用モデル情報・自動生成SVG画像はすべてダミー値です。

---

## 今後の拡張予定

- お気に入り機能・サイズ感評価（小さめ / ちょうど良い / 大きめ）付き購入者レビュー
- 運営管理者（`admin`）向けのブランド・担当者管理UI
- Stripe Webhook連携とメール送信のキュー非同期化
- 検索・絞り込み・非公開404のFeatureテスト追加、本番環境へのデプロイ
