<?php

namespace App\Http\Controllers\Gerant;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gerant\StoreCounterOrderRequest;
use App\Models\Dish;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\MenuPresenter;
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
        $filter = $request->query('etat', 'en-cours');
        $status = OrderStatus::tryFrom((string) $filter);
        $search = trim((string) $request->query('q', ''));

        $orders = $restaurant->orders()
            ->with('orderItems', 'taker:id,name')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('id', (int) ltrim($search, '#'))
                ->orWhere('table_number', $search)
                ->orWhere('customer_phone', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->when($search === '' && $status, fn ($query) => $query->where('status', $status->value))
            ->when($search === '' && $filter === 'en-cours', fn ($query) => $query->whereIn('status', OrderStatus::open()))
            ->when($search === '' && $filter === 'a-encaisser', fn ($query) => $query
                ->where('payment_status', 'pending')->where('status', '!=', OrderStatus::Cancelled->value))
            ->when($filter === 'en-cours' && $search === '', fn ($query) => $query->oldest(), fn ($query) => $query->latest())
            ->simplePaginate(20)
            ->withQueryString();

        return view('gerant.orders.index', [
            'orders' => $orders,
            'filter' => $filter,
            'search' => $search,
            'filters' => ['en-cours' => 'En cours', 'a-encaisser' => 'À encaisser', 'served' => 'Servies', 'cancelled' => 'Annulées', 'toutes' => 'Toutes'],
            'callingTables' => $restaurant->tables()->whereNotNull('waiter_called_at')->orderBy('waiter_called_at')->get(),
            'cashOpen' => $restaurant->openCashSession() !== null,
        ]);
    }

    public function create(Request $request, MenuPresenter $menu)
    {
        $restaurant = $request->user()->restaurant;
        $categories = $menu->categories($restaurant);

        return view('gerant.orders.create', [
            'categories' => $categories,
            'tables' => $restaurant->tables()->where('is_active', true)->get()->sortBy('number', SORT_NATURAL),
            'restaurant' => $restaurant,
            'cart' => [
                'dishes' => $menu->forCart($categories),
                'zones' => $restaurant->deliveryZones()->where('is_active', true)->get(['id', 'name', 'fee']),
                'types' => ['dine_in'],
                'orderUrl' => route('gerant.orders.store'),
                'doneUrl' => route('gerant.orders.index'),
            ],
        ]);
    }

    public function kitchen(Request $request)
    {
        $restaurant = $request->user()->restaurant;

        return view('gerant.kitchen', [
            'columns' => $restaurant->orders()->with('orderItems')->whereIn('status', ['pending', 'preparing'])->oldest()->take(60)->get()->groupBy('status'),
            'dishes' => Dish::whereHas('category.menu', fn ($query) => $query->where('restaurant_id', $restaurant->id)->where('is_active', true))
                ->orderBy('name')->get(['id', 'name', 'is_available', 'category_id']),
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
