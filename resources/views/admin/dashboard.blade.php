@extends('layouts.panel')
@section('title', 'Vue générale')
@section('content')
<section class="grid gap-6 bg-bissap p-5 text-blanc sm:grid-cols-[1.6fr_1fr_1fr] md:p-7">
    <div><p>Abonnements encaissés ce mois-ci</p><p class="font-titre text-5xl font-bold"><x-money :amount="$monthRevenue"/></p></div>
    <div><p>Restaurants ouverts</p><p class="font-titre text-4xl font-bold">{{ $activeRestaurants }} <span class="text-xl">sur {{ $totalRestaurants }}</span></p></div>
    <div><p>Commandes du mois</p><p class="font-titre text-4xl font-bold">{{ number_format($monthOrders, 0, ',', "\u{00A0}") }}</p></div>
</section>
<div class="mt-10 grid gap-12 xl:grid-cols-2">
    <section><h2 class="text-2xl">Abonnements sur 12 mois</h2><x-chart.columns :points="$revenue" label="Abonnements encaissés par mois" money/></section>
    <section><h2 class="text-2xl">À relancer</h2><p class="text-cendre">Fin d'abonnement proche ou dépassée depuis moins de 15 jours.</p>
        <ul class="mt-2 divide-y divide-trait border-y-2 border-charbon">@forelse($expiring as $restaurant)<li class="flex justify-between gap-3 py-3"><span><strong>{{ $restaurant->name }}</strong><span class="block text-sm text-cendre">{{ $restaurant->phone ?: $restaurant->user?->email }}</span></span><span class="text-right font-semibold {{ $restaurant->subscription_expires_at->isPast() ? 'text-piment' : '' }}">{{ $restaurant->subscription_expires_at->isPast() ? 'Terminé le' : 'Finit le' }} {{ $restaurant->subscription_expires_at->format('d/m') }}</span></li>@empty<li class="py-3 text-cendre">Personne à relancer.</li>@endforelse</ul></section>
</div>
<section class="mt-12"><h2 class="text-2xl">Forfaits</h2>
    @foreach($plans as $plan)<div class="flex flex-wrap items-center justify-between gap-3 border-b border-trait py-4"><p><strong class="font-titre text-xl">{{ $plan->name }}</strong>, <x-money :amount="$plan->price_monthly"/> par mois, {{ $plan->max_tables }} tables, {{ $plan->max_menus }} {{ $plan->max_menus > 1 ? 'menus' : 'menu' }}. {{ $plan->restaurants_count }} {{ $plan->restaurants_count > 1 ? 'restaurants' : 'restaurant' }}</p>
        @can('platform.manage')<button type="button" class="btn-trait btn-petit" data-ouvrir="forfait-{{ $plan->id }}">Modifier</button>
        <x-sheet :id="'forfait-'.$plan->id" :title="'Forfait '.$plan->name"><form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="space-y-4">@csrf @method('PUT')<x-field name="price_monthly" :id="'fp-'.$plan->id" label="Prix par mois (FCFA)" type="number" min="0" :value="$plan->price_monthly" required/><x-field name="max_tables" :id="'ft-'.$plan->id" label="Tables" type="number" min="1" :value="$plan->max_tables" required/><x-field name="max_menus" :id="'fm-'.$plan->id" label="Menus actifs" type="number" min="1" :value="$plan->max_menus" required/><button class="btn-principal w-full">Enregistrer</button></form></x-sheet>@endcan</div>@endforeach
</section>
@endsection
