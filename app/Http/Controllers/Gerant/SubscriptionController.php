<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\PaymentService;

class SubscriptionController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index()
    {
        $restaurant = auth()->user()->restaurant;

        // Covers the return from CinetPay when its notification is late.
        $pending = Payment::where('status', 'pending')
            ->whereHas('subscription', fn ($query) => $query->where('restaurant_id', $restaurant->id))
            ->where('created_at', '>=', now()->subDay())
            ->latest('id')
            ->first();

        if ($pending) {
            $this->payments->refresh($pending);
            $restaurant->refresh();
        }

        return view('gerant.subscription', [
            'restaurant' => $restaurant,
            'plans' => Plan::where('is_active', true)->orderBy('price_monthly')->get(),
            'currentPlan' => $restaurant->plan,
        ]);
    }

    public function store(Plan $plan)
    {
        abort_unless($plan->is_active, 404);

        $result = $this->payments->startForSubscription(auth()->user()->restaurant, $plan);

        return response()->json($result, $result['success'] ? 200 : 503);
    }
}
