<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRestaurantExists
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->restaurant) {
            return $next($request);
        }

        abort_unless($request->user()->hasPermission(Permission::ManageRestaurant), 403, "Votre compte n'est rattaché à aucun restaurant.");

        return redirect()->route('gerant.restaurant.edit')
            ->with('info', "Configurez d'abord votre restaurant.");
    }
}
