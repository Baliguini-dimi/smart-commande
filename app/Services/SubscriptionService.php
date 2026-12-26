<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function createPending(Restaurant $restaurant, Plan $plan, int $months = 1, ?string $reference = null): Subscription
    {
        return $restaurant->subscriptions()->create([
            'plan_id' => $plan->id,
            'starts_at' => now(),
            'expires_at' => now()->addMonthsNoOverflow($months),
            'status' => 'pending',
            'payment_ref' => $reference,
            'amount_paid' => $plan->price_monthly * $months,
        ]);
    }

    /**
     * Starts the paid period. Remaining days of the current subscription are kept.
     */
    public function activate(Subscription $subscription, int $months = 1): void
    {
        DB::transaction(function () use ($subscription, $months) {
            $restaurant = Restaurant::lockForUpdate()->findOrFail($subscription->restaurant_id);
            $start = $restaurant->hasActiveSubscription() ? $restaurant->subscription_expires_at : now();
            $end = $start->copy()->addMonthsNoOverflow($months);

            $subscription->update(['status' => 'active', 'starts_at' => $start, 'expires_at' => $end]);
            $restaurant->update(['plan_id' => $subscription->plan_id, 'subscription_expires_at' => $end]);
        });
    }
}
