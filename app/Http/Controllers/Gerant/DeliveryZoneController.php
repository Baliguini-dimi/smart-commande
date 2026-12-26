<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;

class DeliveryZoneController extends Controller
{
    public function store(Request $request)
    {
        $request->user()->restaurant->deliveryZones()->create($request->validate([
            'name' => 'required|string|max:80',
            'fee' => 'required|integer|min:0|max:100000',
        ]));

        return back()->with('success', 'Zone de livraison ajoutée.');
    }

    public function destroy(Request $request, DeliveryZone $zone)
    {
        abort_unless($zone->restaurant_id === $request->user()->restaurant_id, 403);
        $zone->delete();

        return back()->with('success', 'Zone de livraison supprimée.');
    }
}
