<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

// Storefront
Route::get('/', HomeController::class)->name('home');
Route::get('/movies', [MovieController::class, 'index'])->name('movies.index');
Route::get('/ranking', RankingController::class)->name('ranking');
Route::get('/movies/{movie}', [MovieController::class, 'show'])->name('movies.show');

Route::get('/packages', [SubscriptionController::class, 'index'])->name('subscriptions.index');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/{movie}', [CartController::class, 'store'])->name('cart.store');
Route::delete('/cart/{movie}', [CartController::class, 'destroy'])->name('cart.destroy');

// Payment provider callbacks (no session, no CSRF: each gateway verifies the signature)
Route::post('/payments/webhook/{gateway}', PaymentWebhookController::class)
    ->middleware('throttle:120,1')
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('payments.webhook');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Customer area
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

    Route::get('/packages/{package}/checkout', [SubscriptionController::class, 'checkout'])->name('subscriptions.checkout');
    Route::post('/packages/{package}/checkout', [SubscriptionController::class, 'store'])->middleware('throttle:10,1')->name('subscriptions.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/status', [OrderController::class, 'status'])->middleware('throttle:60,1')->name('orders.status');

    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::get('/library/{movie}/watch', [LibraryController::class, 'watch'])->name('library.watch');
    Route::get('/library/{movie}/stream', [LibraryController::class, 'stream'])->name('library.stream');
    Route::get('/library/{movie}/download', [LibraryController::class, 'download'])->name('library.download');
    Route::scopeBindings()->group(function () {
        Route::get('/library/{movie}/episodes/{episode}/stream', [LibraryController::class, 'streamEpisode'])->name('library.episodes.stream');
        Route::get('/library/{movie}/episodes/{episode}/download', [LibraryController::class, 'downloadEpisode'])->name('library.episodes.download');
    });
});

// Admin
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('movies', Admin\MovieController::class)->except('show');
    Route::put('movies/{movie}/quick', [Admin\MovieController::class, 'quickUpdate'])->name('movies.quick-update');
    Route::post('movies/{movie}/episodes/bulk', [Admin\EpisodeController::class, 'bulk'])->name('movies.episodes.bulk');
    Route::resource('movies.episodes', Admin\EpisodeController::class)->except(['create', 'show'])->scoped();
    Route::put('packages/{package}/toggle', [Admin\SubscriptionPackageController::class, 'toggle'])->name('packages.toggle');
    Route::resource('packages', Admin\SubscriptionPackageController::class)->except('show');
    Route::get('subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::resource('genres', Admin\GenreController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('orders', Admin\OrderController::class)->only(['index', 'show']);
    Route::resource('withdrawals', Admin\WithdrawalController::class)->only(['index', 'store', 'destroy']);
    Route::resource('users', Admin\UserController::class)->only(['index', 'show']);
    Route::get('payments', [Admin\PaymentGatewayController::class, 'index'])->name('payments.index');
    Route::put('payments/{gateway}', [Admin\PaymentGatewayController::class, 'update'])->name('payments.update');
    Route::post('payments/{gateway}/activate', [Admin\PaymentGatewayController::class, 'activate'])->name('payments.activate');
});
