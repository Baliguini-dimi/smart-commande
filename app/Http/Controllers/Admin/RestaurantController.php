<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Services\PaystackService;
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

    /** The account is created in the Paystack dashboard. Only its code is kept here, never a bank number. */
    public function paymentAccount(Request $request, Restaurant $restaurant, PaystackService $paystack)
    {
        $code = $request->validate([
            'paystack_subaccount' => ['nullable', 'string', 'max:60', 'regex:/^ACCT_[A-Za-z0-9]+$/'],
        ], [
            'paystack_subaccount.*' => 'Le code du sous-compte commence par ACCT_, suivi de lettres et de chiffres.',
        ])['paystack_subaccount'] ?? null;

        if ($code) {
            $account = $paystack->findSubaccount($code);
            $error = match (true) {
                ! $account => 'Paystack ne trouve pas ce sous-compte, ou ne répond pas.',
                ! $account['active'] => 'Ce sous-compte est désactivé chez Paystack.',
                $account['currency'] !== PaystackService::CURRENCY => 'Ce sous-compte ne reçoit pas de francs CFA.',
                $account['platform_share'] > 0 => 'Chez Paystack, la part de la plateforme doit être de 0 % : tout revient au restaurant.',
                Restaurant::where('paystack_subaccount', $code)->whereKeyNot($restaurant->id)->exists() => 'Ce sous-compte appartient déjà à un autre restaurant.',
                default => null,
            };

            if ($error) {
                return back()->withErrors(['paystack_subaccount' => $error]);
            }
        }

        $restaurant->forceFill(['paystack_subaccount' => $code])->save();
        ActivityLog::record('restaurant.payment_account', $code ? "Paiement en ligne ouvert, sous-compte $code" : 'Paiement en ligne fermé', $restaurant->id);

        return back()->with('success', $code
            ? "Paiement en ligne ouvert pour {$restaurant->name}. Compte Paystack : {$account['name']}."
            : "Paiement en ligne fermé pour {$restaurant->name}.");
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
            $subscriptions->activate($subscription);
        });

        ActivityLog::record('subscription.recorded', "Abonnement de {$data['months']} mois enregistré, référence {$data['payment_ref']}", $restaurant->id);
        Log::info('Subscription recorded by an administrator', [
            'admin_id' => auth()->id(),
            'restaurant_id' => $restaurant->id,
        ] + $data);

        return back()->with('success', "Abonnement de {$restaurant->name} activé.");
    }
}
