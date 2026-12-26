<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Client;
use App\Http\Controllers\Gerant;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    // Single entry point after login or registration, according to the role.
    Route::get('/home', fn (Request $request) => redirect()->route(
        $request->user()->isSuperAdmin() ? 'admin.dashboard' : 'gerant.dashboard'
    ))->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Restaurant manager
Route::middleware(['auth', 'gerant'])->prefix('dashboard')->name('gerant.')->group(function () {
    Route::get('/restaurant/edit', [Gerant\RestaurantController::class, 'edit'])->name('restaurant.edit');
    Route::put('/restaurant', [Gerant\RestaurantController::class, 'update'])->name('restaurant.update');

    Route::middleware('restaurant')->group(function () {
        Route::get('/', [Gerant\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [Gerant\DashboardController::class, 'analytics'])->name('analytics');

        Route::resource('menus', Gerant\MenuController::class)->except('edit');
        Route::post('/menus/{menu}/categories', [Gerant\MenuController::class, 'storeCategory'])->name('menus.categories.store');
        Route::delete('/categories/{category}', [Gerant\MenuController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('/categories/{category}/dishes', [Gerant\MenuController::class, 'storeDish'])->name('categories.dishes.store');
        Route::patch('/dishes/{dish}/toggle', [Gerant\MenuController::class, 'toggleDish'])->name('dishes.toggle');
        Route::delete('/dishes/{dish}', [Gerant\MenuController::class, 'destroyDish'])->name('dishes.destroy');

        Route::resource('tables', Gerant\TableController::class)->except(['show', 'edit']);
        Route::post('/tables/{table}/regenerate', [Gerant\TableController::class, 'regenerateQr'])->name('tables.regenerate');
        Route::patch('/tables/{table}/answer-call', [Gerant\OrderController::class, 'answerCall'])->name('tables.answerCall');

        Route::get('/orders', [Gerant\OrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/status', [Gerant\OrderController::class, 'updateStatus'])->name('orders.updateStatus');
        Route::patch('/orders/{order}/cash', [Gerant\OrderController::class, 'payCash'])->name('orders.payCash');

        Route::get('/subscription', [Gerant\SubscriptionController::class, 'index'])->name('subscription');
        Route::post('/subscription/{plan}', [Gerant\SubscriptionController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('subscription.store');
    });
});

// Platform administration
Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/restaurants', [Admin\RestaurantController::class, 'index'])->name('restaurants.index');
    Route::patch('/restaurants/{restaurant}/toggle', [Admin\RestaurantController::class, 'toggle'])->name('restaurants.toggle');
    Route::post('/restaurants/{restaurant}/subscription', [Admin\RestaurantController::class, 'subscribe'])->name('restaurants.subscribe');
});

// Customer side, opened from the QR code
Route::prefix('menu')->name('client.')->group(function () {
    Route::get('/{slug}/table/{tableNumber}', [Client\MenuController::class, 'show'])->name('menu');

    Route::middleware('throttle:client-actions')->group(function () {
        Route::post('/{slug}/table/{tableNumber}/order', [Client\MenuController::class, 'placeOrder'])->name('order');
        Route::post('/{slug}/table/{tableNumber}/call', [Client\MenuController::class, 'callWaiter'])->name('call');
        Route::post('/payment/{order:public_id}/initiate', [Client\PaymentController::class, 'initiate'])->name('payment.initiate');
    });

    Route::middleware('throttle:client-status')->group(function () {
        Route::get('/order/{order:public_id}/status', [Client\MenuController::class, 'orderStatus'])->name('order.status');
        Route::match(['get', 'post'], '/payment/{order:public_id}/return', [Client\PaymentController::class, 'return'])->name('payment.return');
    });

    Route::post('/payment/notify', [Client\PaymentController::class, 'notify'])
        ->middleware('throttle:payment-notify')
        ->name('payment.notify');
});
