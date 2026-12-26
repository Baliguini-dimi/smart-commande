@extends('layouts.panel')
@section('title', 'Abonnement')
@section('content')
<x-data :value="['base' => route('gerant.subscription')]"/>
<p class="border-l-4 {{ $restaurant->hasActiveSubscription() ? 'border-feuille' : 'border-piment' }} bg-brume p-4 text-lg">@if($restaurant->hasActiveSubscription())<strong>Forfait {{ $currentPlan?->name ?? 'actif' }}</strong> jusqu'au {{ $restaurant->subscription_expires_at->format('d/m/Y') }}.@else<strong>Aucun abonnement actif.</strong> Choisissez un forfait pour recevoir des commandes.@endif</p>
<div class="mt-8 border-t-2 border-charbon" x-data="abonnement">
    <p x-cloak x-show="error" x-text="error" role="alert" class="my-4 border-l-4 border-piment bg-brume p-3 font-semibold"></p>
    @foreach($plans as $plan)
        <section class="grid gap-3 border-b border-trait py-6 md:grid-cols-[1fr_1.6fr_auto_auto] md:items-center md:gap-8">
            <h2 class="text-3xl">{{ $plan->name }}</h2>
            <p>{{ $plan->max_tables }} tables, {{ $plan->max_menus }} {{ $plan->max_menus > 1 ? 'menus actifs' : 'menu actif' }}@foreach((array) $plan->features as $feature), {{ $feature }}@endforeach</p>
            <p><x-money :amount="$plan->price_monthly" class="font-titre text-3xl font-bold text-bissap"/> <span class="text-cendre">par mois</span></p>
            <button type="button" class="btn-principal" @click="subscribe({{ $plan->id }})" :disabled="busy">{{ $currentPlan?->is($plan) ? 'Renouveler' : 'Choisir' }}</button>
        </section>
    @endforeach
    <p class="mt-4 text-cendre">Paiement par Mobile Money. Les jours restants s'ajoutent au nouveau mois.</p>
</div>
@endsection
