<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The public demo has known passwords: visitors may play a full service, nothing else.
 * What is not listed here is refused, so a new form is closed until someone opens it.
 */
class ProtectDemo
{
    private const ALLOWED = [
        'logout',
        'public.order', 'public.reservation',
        'client.order', 'client.call', 'client.payment.initiate',
        'gerant.orders.*', 'gerant.dishes.toggle', 'gerant.tables.answerCall',
        'gerant.cash.*', 'gerant.reservations.update',
    ];

    private const MESSAGE = 'La démonstration ne permet pas cette action.';

    public function handle(Request $request, Closure $next)
    {
        if (! config('app.demo')) {
            return $next($request);
        }

        if ($request->is('register', 'forgot-password', 'reset-password*')) {
            return redirect()->route('login')->with('status', self::MESSAGE);
        }

        if ($request->isMethodSafe() || $request->is('login') || $request->routeIs(...self::ALLOWED)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => self::MESSAGE], 403)
            : back()->withErrors(['demo' => self::MESSAGE]);
    }
}
