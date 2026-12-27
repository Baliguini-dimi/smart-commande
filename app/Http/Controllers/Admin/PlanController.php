<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Plan;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Plans are never deleted: their subscriptions and payments would go with them. */
class PlanController extends Controller
{
    public function store(Request $request)
    {
        $plan = Plan::create($this->validated($request) + ['is_active' => true]);
        ActivityLog::record('plan.created', $this->summary($plan));

        return back()->with('success', "Forfait {$plan->name} ajouté et mis en vente.");
    }

    public function update(Request $request, Plan $plan)
    {
        $before = $plan->name;
        $plan->update($this->validated($request, $plan));
        ActivityLog::record('plan.updated', $this->summary($plan).($before === $plan->name ? '' : ", ancien nom $before"));

        return back()->with('success', "Forfait {$plan->name} modifié. Les abonnements déjà payés ne changent pas.");
    }

    public function toggle(Plan $plan)
    {
        $changed = DB::transaction(function () use ($plan) {
            // Locked together, so two administrators cannot withdraw the last two plans at once.
            $active = Plan::where('is_active', true)->lockForUpdate()->pluck('id');
            $plan->refresh();

            if ($plan->is_active && $active->count() === 1) {
                return false;
            }

            return $plan->update(['is_active' => ! $plan->is_active]);
        });

        if (! $changed) {
            return back()->withErrors(['plan' => 'Gardez au moins un forfait en vente : sans lui, un nouveau restaurant n\'a ni essai ni abonnement.']);
        }

        $status = $plan->is_active ? 'remis en vente' : 'retiré de la vente';
        ActivityLog::record('plan.toggled', "Forfait {$plan->name} $status");

        return back()->with('success', "Forfait {$plan->name} $status.");
    }

    private function validated(Request $request, ?Plan $plan = null): array
    {
        $validator = Validator::make($request->all(), [
            'name' => [$plan ? 'sometimes' : 'required', 'required', 'string', 'max:60', Rule::unique('plans')->ignore($plan)],
            'price_monthly' => 'required|integer|min:1|max:10000000',
            'max_tables' => 'required|integer|min:1|max:1000',
            'max_menus' => 'required|integer|min:1|max:100',
        ], ['name.unique' => 'Un forfait porte déjà ce nom.'], ['price_monthly' => 'prix par mois', 'max_tables' => 'tables', 'max_menus' => 'menus actifs']);

        // Without the old input: every form of the page has the same fields,
        // so the values typed for one plan would fill the others.
        if ($validator->fails()) {
            throw new HttpResponseException(back()->withErrors($validator));
        }

        return $validator->validated();
    }

    private function summary(Plan $plan): string
    {
        return "Forfait {$plan->name} : {$plan->price_monthly} FCFA, {$plan->max_tables} tables, {$plan->max_menus} menus";
    }
}
