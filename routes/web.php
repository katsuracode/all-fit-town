<?php

use App\Http\Controllers\Brand\DashboardController as BrandDashboardController;
use App\Http\Controllers\Brand\ProductController as BrandProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// 公開ページ（トップ＝商品一覧）
Route::get('/', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

// ログイン後のロール別振り分け（Breeze標準テストも壊さない構成）
Route::get('/dashboard', function (Request $request) {
    if ($request->user()->isBrandManager()) {
        return redirect()->route('brand.products.index');
    }

    return redirect()->route('products.index');
})->middleware(['auth', 'verified'])->name('dashboard');

// ブランド担当者用ルート
Route::middleware(['auth', 'role:brand_manager'])
    ->prefix('brand')
    ->name('brand.')
    ->group(function () {
        Route::resource('products', BrandProductController::class)->except(['show']);
    });

// ログイン後のロール別振り分け（brand_manager の遷移先をダッシュボードに変更）
Route::get('/dashboard', function (Request $request) {
    if ($request->user()->isBrandManager()) {
        return redirect()->route('brand.dashboard');
    }

    return redirect()->route('products.index');
})->middleware(['auth', 'verified'])->name('dashboard');

// ブランド担当者用ルート
Route::middleware(['auth', 'role:brand_manager'])
    ->prefix('brand')
    ->name('brand.')
    ->group(function () {
        Route::get('/dashboard', [BrandDashboardController::class, 'index'])->name('dashboard');
        Route::resource('products', BrandProductController::class)->except(['show']);
    });

Route::middleware('auth')->group(function () {
    // カート機能
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    // 注文・注文履歴（※ /orders/create は {order:order_number} より必ず上に置く）
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order:order_number}/success', [OrderController::class, 'success'])->name('orders.success');
    Route::get('/orders/{order:order_number}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
