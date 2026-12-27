<?php

namespace App\Http\Controllers\Gerant;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\JekoService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index()
    {
        $restaurant = auth()->user()->restaurant;

        // Covers the return from Jèko when its notification is late.
        $pending = Payment::whereIn('status', Payment::OPEN)
            ->whereHas('subscription', fn ($query) => $query->where('restaurant_id', $restaurant->id))
            ->where('created_at', '>=', now()->subDay())
            ->latest('id')
            ->first();

        if ($pending) {
            $pending = $this->payments->refresh($pending);
            $restaurant->refresh();
        }

        return view('gerant.subscription', [
            'restaurant' => $restaurant,
            'plans' => Plan::where('is_active', true)->orderBy('price_monthly')->get(),
            'currentPlan' => $restaurant->plan,
            'methods' => JekoService::methods(),
            // Avoids a second payment while the first one is being confirmed.
            'waiting' => $pending?->status === 'pending' && $pending->created_at->gt(now()->subMinutes(15)),
        ]);
    }

    public function store(Request $request, Plan $plan)
    {
        abort_unless($plan->is_active, 404);
        $data = $request->validate([
            'months' => ['required', Rule::in([1, Plan::YEAR])],
            'method' => ['required', Rule::enum(PaymentMethod::class)->only(JekoService::methods())],
        ]);

        $result = $this->payments->startForSubscription($request->user()->restaurant, $plan, (int) $data['months'], PaymentMethod::from($data['method']));

        return response()->json($result, $result['success'] ? 200 : 503);
    }
}
