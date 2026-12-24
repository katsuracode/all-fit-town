# ALL FIT TOWN — 開発ガイドライン

## 概要・技術スタック

- マルチブランド型フィットネスアパレルEC（ポートフォリオ）
- PHP 8.5+ / Laravel 13.x / PostgreSQL (`pgsql`) / Laravel Sail (Docker)
- Blade + Tailwind CSS + Alpine.js（React / Vue は使わない）
- Laravel Breeze (`blade --pest`) / Stripe Checkout (`stripe/stripe-php`) / Mailpit / Pest

## よく使うコマンド

- コンテナ操作：`./vendor/bin/sail up -d`
- DB反映：`./vendor/bin/sail artisan migrate`
- 全件テスト：`./vendor/bin/sail artisan test`
- フロントビルド：`./vendor/bin/sail npm run build`

## アーキテクチャ・実装ルール

- **スリム構成を維持する**：`ProductFeature` や不要な中間テーブルは追加せず、`products.fitness_types` / `products.model_info` は PostgreSQL の `jsonb` で扱う。
- **権限管理**：`users.role`（`UserRole` Enum）と `EnsureRole` ミドルウェア、各 Policy（`ProductPolicy` / `CartItemPolicy` / `OrderPolicy`）で必ず認可チェックを行う。
- **注文・在庫処理**：`DB::transaction()` 内で `cart_items` と `product_skus` を ID 昇順で `lockForUpdate()` し、合計金額はサーバー側で再計算する。
- **外部I/O**：Stripe API 呼び出しとメール送信（`OrderCompleted`）はトランザクションの外で実行する。
- **PostgreSQL 配慮**：大文字小文字を区別しない検索は `whereLike(..., caseSensitive: false)` を使い、`GROUP BY` では SELECT 句の非集計カラムをすべて指定する。
- **マルチブランド分離**：ブランド管理画面の集計・明細は必ず `order_items.brand_id` で自社分に絞り、購入者のメールアドレス・住所は表示しない。
- **シーダー**：自動生成ダミー画像には `seed-` プレフィックスを付け、手動アップロード画像を誤削除しない。

## テスト・コーディング規約

- Feature テストは Intelephense の型誤検知を避けるため `Pest\Laravel` の関数スタイル（`actingAs`, `get`, `post`, `assertDatabaseHas`, `mock` 等）で書く。
- ユーザー作成時は `UserFactory` の `role`（デフォルト `UserRole::Customer`）を前提にする。
- 既存の `docs/` や `.env` の秘密情報をコミットしない。
