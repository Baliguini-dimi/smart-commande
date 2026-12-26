<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRestaurantExists
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()->restaurant) {
            return redirect()->route('gerant.restaurant.edit')
                ->with('info', "Configurez d'abord votre restaurant.");
        }

        return $next($request);
    }
}
