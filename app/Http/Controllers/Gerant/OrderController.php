<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private const STATUSES = ['pending', 'preparing', 'ready', 'served'];

    public function index(Request $request)
    {
        $restaurant = auth()->user()->restaurant;
        $status = $request->query('status', 'all');

        $orders = $restaurant->orders()
            ->with('orderItems')
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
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

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorizeRestaurant($order->restaurant_id);

        $data = $request->validate(['status' => 'required|in:'.implode(',', self::STATUSES)]);
        $order->update($data);

        return response()->json([
            'success' => true,
            'status' => $order->status,
            'message' => 'Statut mis à jour.',
        ]);
    }

    public function payCash(Order $order, PaymentService $payments)
    {
        $this->authorizeRestaurant($order->restaurant_id);
        $payments->recordCash($order);

        return back()->with('success', "Commande #{$order->id} encaissée en espèces.");
    }

    public function answerCall(RestaurantTable $table)
    {
        $this->authorizeRestaurant($table->restaurant_id);
        $table->update(['waiter_called_at' => null]);

        return back();
    }

    private function authorizeRestaurant(int $restaurantId): void
    {
        abort_unless($restaurantId === auth()->user()->restaurant->id, 403, 'Accès non autorisé.');
    }
}
