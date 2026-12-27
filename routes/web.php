<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Client;
use App\Http\Controllers\Gerant;
use App\Http\Controllers\JekoWebhookController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [Client\SiteController::class, 'home'])->name('home');
Route::get('/r/{slug}', [Client\SiteController::class, 'restaurant'])->name('public.restaurant');
Route::get('/r/{slug}/commander', [Client\MenuController::class, 'remote'])->name('public.menu');
Route::get('/commande/{order:public_id}', [Client\MenuController::class, 'track'])->name('client.track');

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    // Single entry point after login or registration, according to the role.
    Route::get('/home', fn (Request $request) => redirect()->route(
        $request->user()->role->isPlatform() ? 'admin.dashboard' : 'gerant.dashboard'
    ))->name('dashboard');

    Route::middleware('two-factor')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

// Restaurant team. Every route names the permission it needs, see App\Enums\Role.
Route::middleware(['auth', 'staff', 'two-factor'])->prefix('dashboard')->name('gerant.')->group(function () {
    Route::middleware('can:restaurant.manage')->group(function () {
        Route::get('/restaurant/edit', [Gerant\RestaurantController::class, 'edit'])->name('restaurant.edit');
        Route::put('/restaurant', [Gerant\RestaurantController::class, 'update'])->name('restaurant.update');
    });

    Route::middleware('restaurant')->group(function () {
        Route::get('/', [Gerant\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [Gerant\DashboardController::class, 'analytics'])->middleware('can:stats.view')->name('analytics');
        Route::get('/journal', [Gerant\DashboardController::class, 'activity'])->middleware('can:stats.view')->name('activity');

        Route::middleware('can:menu.manage')->group(function () {
            Route::resource('menus', Gerant\MenuController::class)->except(['create', 'edit']);
            Route::post('/menus/{menu}/categories', [Gerant\MenuController::class, 'storeCategory'])->name('menus.categories.store');
            Route::delete('/categories/{category}', [Gerant\MenuController::class, 'destroyCategory'])->name('categories.destroy');
            Route::post('/categories/{category}/dishes', [Gerant\MenuController::class, 'storeDish'])->name('categories.dishes.store');
            Route::put('/dishes/{dish}', [Gerant\MenuController::class, 'updateDish'])->name('dishes.update');
            Route::delete('/dishes/{dish}', [Gerant\MenuController::class, 'destroyDish'])->name('dishes.destroy');
            Route::post('/dishes/{dish}/option-groups', [Gerant\OptionController::class, 'store'])->name('dishes.options.store');
            Route::delete('/option-groups/{group}', [Gerant\OptionController::class, 'destroy'])->name('options.destroy');
        });
        Route::patch('/dishes/{dish}/toggle', [Gerant\MenuController::class, 'toggleDish'])->middleware('can:dish.toggle')->name('dishes.toggle');

        Route::middleware('can:tables.manage')->group(function () {
            Route::resource('tables', Gerant\TableController::class)->except(['create', 'show', 'edit']);
            Route::post('/tables/{table}/regenerate', [Gerant\TableController::class, 'regenerateQr'])->name('tables.regenerate');
        });
        Route::patch('/tables/{table}/answer-call', [Gerant\OrderController::class, 'answerCall'])->middleware('can:calls.answer')->name('tables.answerCall');

        Route::get('/orders', [Gerant\OrderController::class, 'index'])->middleware('can:orders.view')->name('orders.index');
        Route::get('/cuisine', [Gerant\OrderController::class, 'kitchen'])->middleware('can:orders.view')->name('kitchen');
        Route::get('/orders/create', [Gerant\OrderController::class, 'create'])->middleware('can:orders.take')->name('orders.create');
        Route::post('/orders', [Gerant\OrderController::class, 'store'])->middleware('can:orders.take')->name('orders.store');
        Route::patch('/orders/{order}/status', [Gerant\OrderController::class, 'updateStatus'])->middleware('can:orders.advance')->name('orders.updateStatus');
        Route::patch('/orders/{order}/pay', [Gerant\OrderController::class, 'pay'])->middleware('can:orders.cash')->name('orders.pay');
        Route::patch('/orders/{order}/cancel', [Gerant\OrderController::class, 'cancel'])->middleware('can:orders.cancel')->name('orders.cancel');
        Route::patch('/orders/{order}/refund', [Gerant\OrderController::class, 'refund'])->middleware('can:orders.refund')->name('orders.refund');

        Route::middleware('can:cash.session')->group(function () {
            Route::get('/cash', [Gerant\CashController::class, 'index'])->name('cash');
            Route::post('/cash/open', [Gerant\CashController::class, 'open'])->name('cash.open');
            Route::post('/cash/close', [Gerant\CashController::class, 'close'])->name('cash.close');
        });

        Route::middleware('can:team.manage')->group(function () {
            Route::get('/team', [Gerant\TeamController::class, 'index'])->name('team');
            Route::post('/team', [Gerant\TeamController::class, 'store'])->name('team.store');
            Route::patch('/team/{member}', [Gerant\TeamController::class, 'update'])->name('team.update');
        });

        Route::get('/reservations', [Gerant\ReservationController::class, 'index'])
            ->middleware('can:reservations.manage')->name('reservations');
        Route::patch('/reservations/{reservation}', [Gerant\ReservationController::class, 'update'])
            ->middleware('can:reservations.manage')->name('reservations.update');

        Route::middleware('can:restaurant.manage')->group(function () {
            Route::post('/delivery-zones', [Gerant\DeliveryZoneController::class, 'store'])->name('zones.store');
            Route::delete('/delivery-zones/{zone}', [Gerant\DeliveryZoneController::class, 'destroy'])->name('zones.destroy');
        });

        Route::middleware('can:subscription.manage')->group(function () {
            Route::get('/subscription', [Gerant\SubscriptionController::class, 'index'])->name('subscription');
            Route::post('/subscription/{plan}', [Gerant\SubscriptionController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('subscription.store');
        });
    });
});

// Platform administration. Support can read, only a super administrator can change.
Route::middleware(['auth', 'can:platform.view', 'two-factor'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/restaurants', [Admin\RestaurantController::class, 'index'])->name('restaurants.index');

    Route::middleware('can:platform.manage')->group(function () {
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::post('/plans', [Admin\PlanController::class, 'store'])->name('plans.store');
        Route::patch('/plans/{plan}/toggle', [Admin\PlanController::class, 'toggle'])->name('plans.toggle');
        Route::put('/plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');
        Route::patch('/restaurants/{restaurant}/toggle', [Admin\RestaurantController::class, 'toggle'])->name('restaurants.toggle');
        Route::post('/restaurants/{restaurant}/subscription', [Admin\RestaurantController::class, 'subscribe'])->name('restaurants.subscribe');
    });
});

// Public page of a restaurant
Route::prefix('r/{slug}')->name('public.')->middleware('throttle:client-actions')->group(function () {
    Route::post('/order', [Client\MenuController::class, 'placeRemoteOrder'])->name('order');
    Route::post('/reservation', [Client\ReservationController::class, 'store'])->name('reservation');
});

Route::post('/jeko/webhook', JekoWebhookController::class)
    ->middleware('throttle:payment-notify')
    ->name('jeko.webhook');

// Customer side, opened from the QR code
Route::prefix('menu')->name('client.')->group(function () {
    Route::get('/{slug}/table/{tableNumber}/{code?}', [Client\MenuController::class, 'show'])->name('menu');

    Route::middleware('throttle:client-actions')->group(function () {
        Route::post('/{slug}/table/{tableNumber}/order/{code?}', [Client\MenuController::class, 'placeOrder'])->name('order');
        Route::post('/{slug}/table/{tableNumber}/call/{code?}', [Client\MenuController::class, 'callWaiter'])->name('call');
        Route::post('/payment/{order:public_id}/initiate', [Client\PaymentController::class, 'initiate'])->name('payment.initiate');
    });

    Route::middleware('throttle:client-status')->group(function () {
        Route::get('/order/{order:public_id}/status', [Client\MenuController::class, 'orderStatus'])->name('order.status');
        Route::get('/payment/{order:public_id}/return', [Client\PaymentController::class, 'return'])->name('payment.return');
    });
});
