<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RestaurantController extends Controller
{
    public function index()
    {
        return view('admin.restaurants.index', [
            'restaurants' => Restaurant::with(['user', 'plan'])->withCount('orders')->latest()->paginate(20),
            'plans' => Plan::where('is_active', true)->orderBy('price_monthly')->get(),
        ]);
    }

    public function toggle(Restaurant $restaurant)
    {
        $restaurant->update(['is_active' => ! $restaurant->is_active]);
        $status = $restaurant->is_active ? 'activé' : 'suspendu';

        ActivityLog::record('restaurant.toggled', "Restaurant $status par la plateforme", $restaurant->id);
        Log::info('Restaurant availability changed', [
            'admin_id' => auth()->id(),
            'restaurant_id' => $restaurant->id,
            'is_active' => $restaurant->is_active,
        ]);

        return back()->with('success', "Restaurant $status.");
    }

    /** Records a subscription paid outside the application (cash, direct transfer). */
    public function subscribe(Request $request, Restaurant $restaurant, SubscriptionService $subscriptions)
    {
        $data = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'months' => 'required|integer|min:1|max:12',
            'payment_ref' => 'required|string|max:100',
        ]);

        DB::transaction(function () use ($data, $restaurant, $subscriptions) {
            $months = (int) $data['months'];
            $subscription = $subscriptions->createPending(
                $restaurant, Plan::findOrFail($data['plan_id']), $months, $data['payment_ref'],
            );
            $subscriptions->activate($subscription, $months);
        });

        ActivityLog::record('subscription.recorded', "Abonnement de {$data['months']} mois enregistré, référence {$data['payment_ref']}", $restaurant->id);
        Log::info('Subscription recorded by an administrator', [
            'admin_id' => auth()->id(),
            'restaurant_id' => $restaurant->id,
        ] + $data);

        return back()->with('success', "Abonnement de {$restaurant->name} activé.");
    }
}
