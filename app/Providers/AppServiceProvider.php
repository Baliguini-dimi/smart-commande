<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }

        // Mobile operators and restaurant Wi-Fi share one IP between many customers:
        // the strict limit is per table, the IP limit stays wide.
        RateLimiter::for('client-actions', fn (Request $request) => [
            Limit::perMinute(6)->by(implode('|', [
                'table', $request->path(), $request->ip(),
            ])),
            Limit::perMinute(60)->by('ip|'.$request->ip()),
        ]);

        RateLimiter::for('client-status', fn (Request $request) => Limit::perMinute(30)->by($request->path().'|'.$request->ip()));

        RateLimiter::for('payment-notify', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('two-factor', fn (Request $request) => [
            Limit::perMinute(5)->by('two-factor|'.$request->user()?->id),
            Limit::perDay(40)->by('two-factor-day|'.$request->user()?->id),
        ]);

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
