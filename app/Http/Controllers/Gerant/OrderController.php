<?php

namespace App\Http\Controllers\Gerant;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gerant\StoreCounterOrderRequest;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders, private PaymentService $payments) {}

    public function index(Request $request)
    {
        $restaurant = $request->user()->restaurant;
        $status = OrderStatus::tryFrom((string) $request->query('status', ''));

        $orders = $restaurant->orders()
            ->with('orderItems')
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = $restaurant->orders()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return view('gerant.orders.index', [
            'orders' => $orders,
            'counts' => $counts,
            'pendingOrdersCount' => $counts['pending'] ?? 0,
            'callingTables' => $restaurant->tables()->whereNotNull('waiter_called_at')->orderBy('waiter_called_at')->get(),
        ]);
    }

    public function store(StoreCounterOrderRequest $request)
    {
        $restaurant = $request->user()->restaurant;
        $table = $request->validated('type') === OrderType::DineIn->value
            ? $restaurant->tables()->findOrFail($request->validated('table_id'))
            : null;
        $order = $this->orders->place($restaurant, $request->validated(), $table, $request->user());

        return response()->json(['success' => true, 'id' => $order->id, 'message' => "Commande #{$order->id} envoyée en cuisine."], 201);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorizeRestaurant($order->restaurant_id);
        $data = $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)]]);
        $order = $this->orders->advance($order, OrderStatus::from($data['status']), $request->user());

        return $request->expectsJson()
            ? response()->json(['success' => true, 'status' => $order->status, 'message' => 'Statut mis à jour.'])
            : back();
    }

    public function pay(Request $request, Order $order)
    {
        $this->authorizeRestaurant($order->restaurant_id);
        $data = $request->validate(['method' => ['required', Rule::enum(PaymentMethod::class)]]);
        $method = PaymentMethod::from($data['method']);
        $this->payments->recordAtCounter($order, $method, $request->user());

        return back()->with('success', "Commande #{$order->id} encaissée, {$method->label()}.");
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorizeRestaurant($order->restaurant_id);
        $data = $request->validate(
            ['reason' => 'required|string|min:3|max:200'],
            ['reason.required' => "Indiquez la raison de l'annulation."],
        );
        $this->orders->cancel($order, $data['reason'], $request->user());

        return back()->with('success', "Commande #{$order->id} annulée.");
    }

    public function refund(Request $request, Order $order)
    {
        $this->authorizeRestaurant($order->restaurant_id);
        $this->payments->refund($order, $request->user());

        return back()->with('success', "Commande #{$order->id} remboursée.");
    }

    public function answerCall(RestaurantTable $table)
    {
        $this->authorizeRestaurant($table->restaurant_id);
        $table->update(['waiter_called_at' => null]);

        return back();
    }

    private function authorizeRestaurant(int $restaurantId): void
    {
        abort_unless($restaurantId === auth()->user()->restaurant_id, 403, 'Accès non autorisé.');
    }
}
