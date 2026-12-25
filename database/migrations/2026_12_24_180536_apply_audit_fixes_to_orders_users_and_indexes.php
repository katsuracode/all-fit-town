<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('status')->default('pending')->change();
            $table->string('stripe_checkout_session_id')->nullable()->unique()->after('stripe_payment_intent_id');
            $table->index(['user_id', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['is_published', 'created_at']);
            $table->index(['brand_id', 'is_published']);
            $table->index(['category', 'is_published']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->index(['brand_id', 'order_id']);
            $table->index('order_id');
            $table->index('product_sku_id');
        });

        // SQLite テスト環境で構文エラーにならないよう pgsql 限定で GIN インデックスを作成
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX products_fitness_types_gin_index ON products USING GIN (fitness_types)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS products_fitness_types_gin_index');
        }

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropIndex(['brand_id', 'order_id']);
            $table->dropIndex(['order_id']);
            $table->dropIndex(['product_sku_id']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['is_published', 'created_at']);
            $table->dropIndex(['brand_id', 'is_published']);
            $table->dropIndex(['category', 'is_published']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'status', 'created_at']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropUnique(['stripe_checkout_session_id']);
            $table->dropColumn('stripe_checkout_session_id');
            $table->string('status')->default('paid')->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
