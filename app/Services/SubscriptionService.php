<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public const TRIAL_DAYS = 30;

    /** Given once, when the owner creates the restaurant. */
    public function startTrial(Restaurant $restaurant): void
    {
        if (! $plan = Plan::forTrial()) {
            return;
        }

        $end = now()->startOfSecond()->addDays(self::TRIAL_DAYS);
        $restaurant->forceFill(['plan_id' => $plan->id, 'trial_ends_at' => $end, 'subscription_expires_at' => $end])->save();
        ActivityLog::record('subscription.trial', 'Essai gratuit de '.self::TRIAL_DAYS." jours, forfait {$plan->name}", $restaurant->id);
    }

    public function createPending(Restaurant $restaurant, Plan $plan, int $months = 1, ?string $reference = null): Subscription
    {
        return $restaurant->subscriptions()->create([
            'plan_id' => $plan->id,
            'months' => $months,
            'starts_at' => now(),
            'expires_at' => now()->addMonthsNoOverflow($months),
            'status' => 'pending',
            'payment_ref' => $reference,
            'amount_paid' => $plan->priceFor($months),
        ]);
    }

    /**
     * Starts the paid period. Remaining days are kept, converted to the price of the new plan when it changes.
     */
    public function activate(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription) {
            $restaurant = Restaurant::lockForUpdate()->findOrFail($subscription->restaurant_id);
            $start = $this->startOfPeriod($restaurant, $subscription->plan);
            $end = $start->copy()->addMonthsNoOverflow($subscription->months);

            $subscription->update(['status' => 'active', 'starts_at' => $start, 'expires_at' => $end]);
            $restaurant->update(['plan_id' => $subscription->plan_id, 'subscription_expires_at' => $end]);
            $this->applyLimits($restaurant, $subscription->plan);
        });
    }

    private function startOfPeriod(Restaurant $restaurant, Plan $new): CarbonInterface
    {
        if (! $restaurant->hasActiveSubscription()) {
            return now();
        }

        $old = $restaurant->plan;

        if (! $old || $old->is($new) || $new->price_monthly <= 0) {
            return $restaurant->subscription_expires_at;
        }

        // Free days have no price: converted to a cheaper plan, they would multiply.
        $paidFrom = $restaurant->trial_ends_at?->isFuture() ? $restaurant->trial_ends_at : now();

        // Ten days left at 5 000 F are worth five days at 10 000 F.
        $left = max(0, $paidFrom->diffInSeconds($restaurant->subscription_expires_at));

        return $paidFrom->copy()->addSeconds((int) ($left * $old->price_monthly / $new->price_monthly));
    }

    /** Beyond the limits of the plan, the most recent tables and menus are closed, never deleted. */
    private function applyLimits(Restaurant $restaurant, Plan $plan): void
    {
        foreach (['tables' => $plan->max_tables, 'menus' => $plan->max_menus] as $relation => $limit) {
            $kept = $restaurant->$relation()->where('is_active', true)->orderBy('id')->take($limit)->pluck('id');
            $closed = $restaurant->$relation()->where('is_active', true)->whereNotIn('id', $kept)->update(['is_active' => false]);

            if ($closed) {
                ActivityLog::record('subscription.limits', "Forfait {$plan->name} : $closed ".($relation === 'tables' ? 'table(s) fermée(s)' : 'menu(s) caché(s)'), $restaurant->id);
            }
        }
    }
}
