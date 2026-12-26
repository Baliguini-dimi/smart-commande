<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        return view('gerant.reservations', [
            'days' => $request->user()->restaurant->reservations()
                ->where('reserved_at', '>=', today())
                ->orderBy('reserved_at')
                ->take(100)
                ->get()
                ->groupBy(fn (Reservation $reservation) => $reservation->reserved_at->toDateString()),
        ]);
    }

    public function update(Request $request, Reservation $reservation)
    {
        abort_unless($reservation->restaurant_id === $request->user()->restaurant_id, 403);
        $reservation->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Reservation::STATUSES))],
        ]));

        return back()->with('success', "Réservation de {$reservation->name} : {$reservation->statusLabel()}.");
    }
}
