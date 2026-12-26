<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function update(Request $request, Plan $plan)
    {
        $plan->update($request->validate([
            'price_monthly' => 'required|integer|min:0|max:10000000',
            'max_tables' => 'required|integer|min:1|max:1000',
            'max_menus' => 'required|integer|min:1|max:100',
        ]));
        ActivityLog::record('plan.updated', "Forfait {$plan->name} : {$plan->price_monthly} FCFA, {$plan->max_tables} tables, {$plan->max_menus} menus");

        return back()->with('success', "Forfait {$plan->name} modifié. Les abonnements déjà payés ne changent pas.");
    }
}
