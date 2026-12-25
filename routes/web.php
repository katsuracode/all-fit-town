<?php

use App\Http\Controllers\Brand\DashboardController as BrandDashboardController;
use App\Http\Controllers\Brand\ProductController as BrandProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// 公開ページ（トップ＝商品一覧）
Route::get('/', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

// Stripe Webhook（auth / CSRF 除外。bootstrap/app.php で例外登録済み）
Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

// ログイン後のロール別振り分け
Route::get('/dashboard', function (Request $request) {
    if ($request->user()->isBrandManager()) {
        return redirect()->route('brand.dashboard');
    }

    return redirect()->route('products.index');
})->middleware('auth')->name('dashboard');

// ブランド担当者用ルート
Route::middleware(['auth', 'role:brand_manager'])
    ->prefix('brand')
    ->name('brand.')
    ->group(function () {
        Route::get('/dashboard', [BrandDashboardController::class, 'index'])->name('dashboard');
        Route::resource('products', BrandProductController::class)->except(['show']);
    });

Route::middleware('auth')->group(function () {
    // カート機能（PostgreSQL 22P02 エラー回避のため数値制約を付与）
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{cartItem}', [CartController::class, 'update'])
        ->whereNumber('cartItem')
        ->name('cart.update');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])
        ->whereNumber('cartItem')
        ->name('cart.destroy');

    // 注文・注文履歴（※ /orders/create は {order:order_number} より必ず上に置く）
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order:order_number}/success', [OrderController::class, 'success'])->name('orders.success');
    // GET は Stripe Checkout の cancel_url リダイレクト専用（内部でセッション状態確認・失効を実行）
    Route::get('/orders/{order:order_number}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    // POST は注文詳細画面の手動キャンセルボタン用
    Route::post('/orders/{order:order_number}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel.manual');
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
