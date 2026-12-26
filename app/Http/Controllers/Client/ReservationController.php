<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreRemoteOrderRequest;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function store(Request $request, string $slug)
    {
        $restaurant = Restaurant::where('slug', $slug)->where('is_active', true)->firstOrFail();
        abort_unless($restaurant->accepts_reservations && $restaurant->hasActiveSubscription(), 403, 'Ce restaurant ne prend pas de réservation.');

        $data = $request->validate([
            'name' => 'required|string|max:80',
            'phone' => ['required', 'string', StoreRemoteOrderRequest::PHONE],
            'guests' => 'required|integer|min:1|max:60',
            'reserved_at' => 'required|date|after:now|before:+3 months',
            'note' => 'nullable|string|max:300',
        ], [
            'phone.regex' => 'Entrez un numéro de téléphone valide.',
            'reserved_at.after' => 'Choisissez une date à venir.',
            'reserved_at.before' => 'Les réservations sont ouvertes sur trois mois.',
        ]);

        $restaurant->reservations()->create($data);
        $message = 'Votre demande est envoyée. Le restaurant vous appelle pour confirmer.';

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $message])
            : back()->with('success', $message);
    }
}
