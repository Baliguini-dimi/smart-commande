<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Mandatory for the accounts of the platform, optional for a restaurant team. */
class EnsureTwoFactor
{
    public const SESSION = 'two_factor_user';

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user->two_factor_confirmed_at) {
            return $user->role->isPlatform() ? redirect()->route('two-factor.setup') : $next($request);
        }

        if ($request->session()->get(self::SESSION) !== $user->id) {
            return redirect()->guest(route('two-factor.challenge'));
        }

        return $next($request);
    }
}
