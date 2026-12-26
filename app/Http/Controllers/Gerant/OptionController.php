<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Models\Dish;
use App\Models\OptionGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OptionController extends Controller
{
    public function store(Request $request, Dish $dish)
    {
        Gate::authorize('update', $dish->category->menu);
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'min_choices' => 'required|integer|min:0|max:10',
            'max_choices' => 'required|integer|min:1|max:10|gte:min_choices',
            'options' => 'required|array|min:1|max:20',
            'options.*.name' => 'required|string|max:80',
            'options.*.extra_price' => 'nullable|integer|min:0|max:1000000',
        ]);

        DB::transaction(function () use ($dish, $data) {
            $group = $dish->optionGroups()->create([
                'name' => $data['name'],
                'min_choices' => $data['min_choices'],
                'max_choices' => $data['max_choices'],
                'sort_order' => $dish->optionGroups()->count(),
            ]);

            foreach (array_values($data['options']) as $position => $option) {
                $group->options()->create([
                    'name' => $option['name'],
                    'extra_price' => $option['extra_price'] ?? 0,
                    'sort_order' => $position,
                ]);
            }
        });

        return back()->with('success', 'Choix ajoutés au plat.');
    }

    public function destroy(OptionGroup $group)
    {
        Gate::authorize('update', $group->dish->category->menu);
        $group->delete();

        return back()->with('success', 'Choix supprimés.');
    }
}
