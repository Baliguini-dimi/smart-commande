<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreOrderRequest;
use App\Http\Requests\Client\StoreRemoteOrderRequest;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Services\OrderService;

class MenuController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function show(string $slug, string $tableNumber)
    {
        $restaurant = $this->findRestaurant($slug);

        if (! $restaurant->hasActiveSubscription()) {
            return view('client.expired', compact('restaurant'));
        }

        $table = $this->findTable($restaurant, $tableNumber);

        $menu = $restaurant->menus()
            ->where('is_active', true)
            ->with(['categories.dishes' => fn ($dishes) => $dishes->where('is_available', true)->with('optionGroups.options')])
            ->first();

        if (! $menu) {
            return view('client.no-menu', compact('restaurant'));
        }

        return view('client.menu', compact('restaurant', 'table', 'menu'));
    }

    public function placeOrder(StoreOrderRequest $request, string $slug, string $tableNumber)
    {
        $restaurant = $this->findOpenRestaurant($slug);
        $order = $this->orders->place($restaurant, $request->validated(), $this->findTable($restaurant, $tableNumber));

        return response()->json([
            'success' => true,
            'order_id' => $order->public_id,
            'total' => $order->total_amount,
            'message' => 'Commande envoyée avec succès !',
        ]);
    }

    public function placeRemoteOrder(StoreRemoteOrderRequest $request, string $slug)
    {
        $order = $this->orders->place($this->findOpenRestaurant($slug), $request->validated());

        return response()->json([
            'success' => true,
            'order_id' => $order->public_id,
            'total' => $order->total_amount,
            'message' => 'Commande envoyée avec succès !',
        ]);
    }

    public function callWaiter(string $slug, string $tableNumber)
    {
        $table = $this->findTable($this->findOpenRestaurant($slug), $tableNumber);
        $table->update(['waiter_called_at' => now()]);

        return response()->json(['success' => true, 'message' => 'Votre appel a été transmis au restaurant.']);
    }

    public function orderStatus(Order $order)
    {
        return response()->json([
            'status' => $order->status,
            'label' => $order->statusLabel(),
            'total' => $order->total_amount,
            'payment' => $order->payment_status,
        ]);
    }

    private function findRestaurant(string $slug): Restaurant
    {
        return Restaurant::where('slug', $slug)->where('is_active', true)->firstOrFail();
    }

    private function findOpenRestaurant(string $slug): Restaurant
    {
        $restaurant = $this->findRestaurant($slug);
        abort_unless($restaurant->hasActiveSubscription(), 403, 'Ce restaurant ne prend pas de commande pour le moment.');

        return $restaurant;
    }

    private function findTable(Restaurant $restaurant, string $number): RestaurantTable
    {
        return $restaurant->tables()->where('number', $number)->where('is_active', true)->firstOrFail();
    }
}
