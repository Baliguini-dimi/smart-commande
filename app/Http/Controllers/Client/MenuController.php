<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreOrderRequest;
use App\Http\Requests\Client\StoreRemoteOrderRequest;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Services\MenuPresenter;
use App\Services\OrderService;
use App\Services\PaymentService;

class MenuController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private MenuPresenter $menu,
        private PaymentService $payments,
    ) {}

    /** Opened from the QR code of a table. */
    public function show(string $slug, string $tableNumber, ?string $code = null)
    {
        $restaurant = $this->findRestaurant($slug);

        return $this->menuPage($restaurant, $this->findTable($restaurant, $tableNumber, $code));
    }

    /** Opened from the public page, for takeaway and delivery. */
    public function remote(string $slug)
    {
        $restaurant = $this->findRestaurant($slug);

        if (! $restaurant->acceptsRemoteOrders()) {
            return redirect()->route('public.restaurant', $slug);
        }

        return $this->menuPage($restaurant);
    }

    private function menuPage(Restaurant $restaurant, ?RestaurantTable $table = null)
    {
        if (! $restaurant->hasActiveSubscription() || ! $restaurant->is_taking_orders) {
            return view('client.closed', compact('restaurant'));
        }

        $categories = $this->menu->categories($restaurant);

        if ($categories->isEmpty()) {
            return view('client.closed', compact('restaurant'));
        }

        return view('client.menu', [
            'restaurant' => $restaurant,
            'table' => $table,
            'categories' => $categories,
            'cart' => [
                'dishes' => $this->menu->forCart($categories),
                'zones' => $table ? [] : $restaurant->deliveryZones()->where('is_active', true)->get(['id', 'name', 'fee']),
                'remote' => ! $table,
                'storageName' => 'panier-'.$restaurant->id.'-'.($table?->id ?? 'web'),
                'orderUrl' => $table
                    ? route('client.order', [$restaurant->slug, $table->number, $table->access_code])
                    : route('public.order', $restaurant->slug),
                'callUrl' => $table ? route('client.call', [$restaurant->slug, $table->number, $table->access_code]) : null,
                'types' => array_values(array_filter([
                    $restaurant->accepts_takeaway ? 'takeaway' : null,
                    $restaurant->accepts_delivery ? 'delivery' : null,
                ])),
            ],
        ]);
    }

    /** Page where the customer follows an order. */
    public function track(Order $order)
    {
        return view('client.track', [
            'order' => $order->load('orderItems', 'restaurant'),
            'mobilePayment' => $this->payments->acceptsOnline($order),
        ]);
    }

    public function placeOrder(StoreOrderRequest $request, string $slug, string $tableNumber, ?string $code = null)
    {
        $restaurant = $this->findOpenRestaurant($slug);
        $order = $this->orders->place($restaurant, $request->validated(), $this->findTable($restaurant, $tableNumber, $code));

        return response()->json([
            'success' => true,
            'order_id' => $order->public_id,
            'track_url' => route('client.track', $order),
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
            'track_url' => route('client.track', $order),
            'total' => $order->total_amount,
            'message' => 'Commande envoyée avec succès !',
        ]);
    }

    public function callWaiter(string $slug, string $tableNumber, ?string $code = null)
    {
        $table = $this->findTable($this->findOpenRestaurant($slug), $tableNumber, $code);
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

    private function findTable(Restaurant $restaurant, string $number, ?string $code): RestaurantTable
    {
        $table = $restaurant->tables()->where('number', $number)->where('is_active', true)->firstOrFail();
        // The number is easy to guess, the code is only on the table.
        abort_if($table->access_code !== null && ! hash_equals($table->access_code, (string) $code), 404);

        return $table;
    }
}
