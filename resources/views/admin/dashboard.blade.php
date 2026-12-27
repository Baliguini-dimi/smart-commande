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
<section class="mt-12">
    <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-2xl">Forfaits</h2>@can('platform.manage')<button type="button" class="btn-principal btn-petit" data-ouvrir="forfait-nouveau">Ajouter un forfait</button>@endcan</div>
    @forelse($plans as $plan)<div class="flex flex-wrap items-center justify-between gap-3 border-b border-trait py-4">
        <div><p><strong class="font-titre text-xl">{{ $plan->name }}</strong>, <x-money :amount="$plan->price_monthly"/> par mois, {{ $plan->max_tables }} {{ $plan->max_tables > 1 ? 'tables' : 'table' }}, {{ $plan->max_menus }} {{ $plan->max_menus > 1 ? 'menus' : 'menu' }}. {{ $plan->restaurants_count }} {{ $plan->restaurants_count > 1 ? 'restaurants' : 'restaurant' }}</p>
            @if(! $plan->is_active)<p class="text-sm font-semibold text-piment">Retiré de la vente</p>@elseif($plan->is($trialPlan))<p class="text-sm font-semibold text-feuille">Donné pendant l'essai de {{ App\Services\SubscriptionService::TRIAL_DAYS }} jours</p>@endif</div>
        @can('platform.manage')<div class="flex flex-wrap gap-2"><button type="button" class="btn-trait btn-petit" data-ouvrir="forfait-{{ $plan->id }}">Modifier</button><x-action :to="route('admin.plans.toggle', $plan)" :confirm="$plan->is_active ? 'Retirer '.$plan->name.' de la vente ? Les restaurants qui l\'ont gardent leur période payée.' : null">{{ $plan->is_active ? 'Retirer de la vente' : 'Remettre en vente' }}</x-action></div>@endcan</div>
    @empty<p class="mt-4 border-l-4 border-piment bg-brume p-4"><strong>Aucun forfait.</strong> Un nouveau restaurant ne reçoit pas d'essai et ses clients ne peuvent pas commander.</p>@endforelse
    @can('platform.manage')
        @foreach($plans->concat([new App\Models\Plan]) as $plan)@php $key = $plan->id ?? 'nouveau'; @endphp
        <x-sheet :id="'forfait-'.$key" :title="$plan->exists ? 'Forfait '.$plan->name : 'Nouveau forfait'"><form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="space-y-4">@csrf @if($plan->exists)@method('PUT')@endif
            <x-field name="name" :id="'fn-'.$key" label="Nom" :value="$plan->name" required maxlength="60"/><x-field name="price_monthly" :id="'fp-'.$key" label="Prix par mois (FCFA)" type="number" min="1" :value="$plan->price_monthly" hint="Une année se paie dix mois." required/><x-field name="max_tables" :id="'ft-'.$key" label="Tables" type="number" min="1" :value="$plan->max_tables" required/><x-field name="max_menus" :id="'fm-'.$key" label="Menus actifs" type="number" min="1" :value="$plan->max_menus" required/><button class="btn-principal w-full">{{ $plan->exists ? 'Enregistrer' : 'Ajouter et mettre en vente' }}</button></form></x-sheet>
        @endforeach
    @endcan
</section>
@endsection
