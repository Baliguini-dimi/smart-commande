@extends('layouts.base')
@php
    $user = auth()->user();
    $links = $user->role->isPlatform()
        ? [['admin.dashboard', 'Vue générale', 'stats', null], ['admin.restaurants.index', 'Restaurants', 'boutique', null], ['admin.users.index', 'Comptes', 'equipe', 'platform.manage']]
        : [
            ['gerant.dashboard', "Aujourd'hui", 'accueil', 'stats.view'],
            ['gerant.orders.index', 'Commandes', 'liste', 'orders.view'],
            ['gerant.kitchen', 'Cuisine', 'marmite', 'orders.view'],
            ['gerant.cash', 'Caisse', 'caisse', 'cash.session'],
            ['gerant.reservations', 'Réservations', 'calendrier', 'reservations.manage'],
            ['gerant.analytics', 'Statistiques', 'stats', 'stats.view'],
            ['gerant.menus.index', 'Carte', 'carte', 'menu.manage'],
            ['gerant.tables.index', 'Tables et QR', 'qr', 'tables.manage'],
            ['gerant.team', 'Équipe', 'equipe', 'team.manage'],
            ['gerant.activity', 'Journal', 'journal', 'stats.view'],
            ['gerant.restaurant.edit', 'Restaurant', 'reglages', 'restaurant.manage'],
            ['gerant.subscription', 'Abonnement', 'billet', 'subscription.manage'],
        ];
    $links = array_values(array_filter($links, fn ($link) => ! $link[3] || $user->can($link[3])));
    $active = fn ($route) => request()->routeIs($route, str_replace('.index', '.*', $route));
    $restaurant = $user->restaurant;
@endphp

@section('manifest', 'manifest-equipe.webmanifest')
@section('body')
<div class="lg:grid lg:min-h-screen lg:grid-cols-[15rem_1fr]">
    <aside class="sans-impression hidden bg-charbon text-blanc lg:block">
        <div class="sticky top-0 flex h-screen flex-col overflow-y-auto">
            <a href="{{ route('dashboard') }}" class="block px-5 py-6"><img src="/brand/logo-light.svg" alt="Au Grin" width="130" height="70"></a>
            <nav class="flex-1" aria-label="Navigation">
                @foreach($links as [$route, $label, $icon])
                    <a href="{{ route($route) }}" @if($active($route)) aria-current="page" @endif class="flex items-center gap-3 border-l-4 px-4 py-2.5 font-semibold {{ $active($route) ? 'border-banane bg-bissap' : 'border-transparent hover:bg-blanc/10' }}"><x-icon :name="$icon" class="h-5 w-5"/>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="border-t border-blanc/20 p-4">
                <a href="{{ route('profile.edit') }}" class="block py-1 font-semibold hover:underline">{{ $user->name }}</a>
                <p class="text-sm text-trait">{{ $user->role->label() }}</p>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="mt-2 flex items-center gap-2 py-2 text-sm hover:underline"><x-icon name="sortie" class="h-4 w-4"/>Se déconnecter</button></form>
            </div>
        </div>
    </aside>

    <div class="min-w-0 pb-24 lg:pb-10">
        <header class="border-b-2 border-charbon">
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 md:px-8">
                <div class="min-w-0">
                    <p class="truncate text-sm text-cendre">{{ $user->role->isPlatform() ? 'Plateforme' : $restaurant?->name }}</p>
                    <h1 class="text-3xl">@yield('title')</h1>
                </div>
                <div class="sans-impression flex flex-wrap gap-2">@yield('actions')</div>
            </div>
        </header>
        <p id="hors-ligne" hidden role="status" class="bg-banane px-4 py-2 font-semibold md:px-8">Connexion perdue. Les informations affichées peuvent dater.</p>

        <main id="contenu" class="px-4 py-6 md:px-8">
            @if($restaurant && ! $user->role->isPlatform() && ! $restaurant->hasActiveSubscription())
                <p class="mb-5 border-l-4 border-piment bg-brume p-3"><strong>L'abonnement est arrêté :</strong> les clients ne peuvent plus commander. @can('subscription.manage')<a class="font-semibold text-bissap underline" href="{{ route('gerant.subscription') }}">Choisir un forfait</a>@else Prévenez le propriétaire.@endcan</p>
            @elseif($restaurant && $user->can('subscription.manage') && ! request()->routeIs('gerant.subscription') && ($restaurant->isOnTrial() || $restaurant->subscription_expires_at->lt(now()->addDays(7))))
                <p class="mb-5 border-l-4 border-banane bg-brume p-3"><strong>{{ $restaurant->isOnTrial() ? 'Essai gratuit' : 'Abonnement' }} jusqu'au {{ $restaurant->subscription_expires_at->format('d/m/Y') }}.</strong> <a class="font-semibold text-bissap underline" href="{{ route('gerant.subscription') }}">{{ $restaurant->isOnTrial() ? 'Voir les forfaits' : 'Renouveler' }}</a></p>
            @endif
            @foreach(['success' => 'border-feuille', 'info' => 'border-banane', 'status' => 'border-feuille'] as $type => $border)
                @if(is_string(session($type)) && ! in_array(session($type), ['profile-updated', 'password-updated']))<p class="mb-5 border-l-4 {{ $border }} bg-brume p-3 font-semibold" role="status">{{ session($type) }}</p>@endif
            @endforeach
            @if($errors->any())<div class="mb-5 border-l-4 border-piment bg-brume p-3" role="alert">@foreach($errors->all() as $error)<p class="font-semibold">{{ $error }}</p>@endforeach</div>@endif
            @yield('content')
        </main>
    </div>

    <nav class="sans-impression fixed inset-x-0 bottom-0 z-30 flex border-t-2 border-charbon bg-blanc pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Navigation">
        @foreach(array_slice($links, 0, count($links) > 5 ? 4 : 5) as [$route, $label, $icon])
            <a href="{{ route($route) }}" @if($active($route)) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-0.5 py-2 text-xs font-semibold {{ $active($route) ? 'bg-bissap text-blanc' : '' }}"><x-icon :name="$icon"/><span class="max-w-full truncate px-0.5">{{ $label }}</span></a>
        @endforeach
        <button type="button" class="flex flex-1 flex-col items-center gap-0.5 py-2 text-xs font-semibold" data-ouvrir="plus"><x-icon name="reglages"/>Plus</button>
    </nav>
    <x-sheet id="plus" :title="$user->name">
        <p class="-mt-3 text-cendre">{{ $user->role->label() }}</p>
        <div class="mt-3 divide-y divide-trait">
            @foreach($links as [$route, $label, $icon])<a href="{{ route($route) }}" class="flex items-center gap-3 py-3 text-lg font-semibold"><x-icon :name="$icon"/>{{ $label }}</a>@endforeach
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 py-3 text-lg font-semibold"><x-icon name="crayon"/>Mon profil</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex w-full items-center gap-3 py-3 text-lg font-semibold"><x-icon name="sortie"/>Se déconnecter</button></form>
        </div>
    </x-sheet>
</div>
@endsection
