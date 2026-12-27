@extends('layouts.panel')
@section('title', 'Abonnement')
@section('content')
<x-data :value="['base' => route('gerant.subscription')]"/>
<p class="border-l-4 {{ $restaurant->hasActiveSubscription() ? 'border-feuille' : 'border-piment' }} bg-brume p-4 text-lg">@if($restaurant->hasActiveSubscription())<strong>{{ $restaurant->isOnTrial() ? 'Essai gratuit, forfait' : 'Forfait' }} {{ $currentPlan?->name ?? 'actif' }}</strong> jusqu'au {{ $restaurant->subscription_expires_at->format('d/m/Y') }}.@else<strong>Aucun abonnement actif.</strong> Choisissez un forfait pour recevoir des commandes.@endif</p>
@if($waiting)<p class="mt-4 border-l-4 border-banane bg-brume p-4" role="status"><strong>Un paiement attend sa confirmation.</strong> Si vous venez de payer, <a class="font-semibold text-bissap underline" href="{{ route('gerant.subscription') }}">actualisez la page</a> dans un instant avant de recommencer.</p>@endif
<div class="mt-8 border-t-2 border-charbon" x-data="abonnement">
    <div class="flex flex-wrap gap-2 py-4" role="group" aria-label="Durée payée">
        <button type="button" class="filtre" aria-pressed="true" :aria-pressed="(months === 1).toString()" @click="months = 1">Par mois</button>
        <button type="button" class="filtre" aria-pressed="false" :aria-pressed="(months === 12).toString()" @click="months = 12">Par an, 2 mois offerts</button>
    </div>
    <div class="flex flex-wrap items-center gap-2 pb-4" role="group" aria-labelledby="moyen">
        <span id="moyen" class="etiquette w-full">Payer avec</span>
        @foreach($methods as $method)<button type="button" class="filtre" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" :aria-pressed="(method === '{{ $method->value }}').toString()" @click="method = '{{ $method->value }}'">{{ $method->label() }}</button>@endforeach
    </div>
    <p x-cloak x-show="error" x-text="error" role="alert" class="my-4 border-l-4 border-piment bg-brume p-3 font-semibold"></p>
    @foreach($plans as $plan)
        <section class="grid gap-3 border-b border-trait py-6 md:grid-cols-[1fr_1.6fr_auto_auto] md:items-center md:gap-8">
            <h2 class="text-3xl">{{ $plan->name }}</h2>
            <p>{{ $plan->max_tables }} tables, {{ $plan->max_menus }} {{ $plan->max_menus > 1 ? 'menus actifs' : 'menu actif' }}@foreach((array) $plan->features as $feature), {{ $feature }}@endforeach</p>
            <div>
                <p x-show="months === 1"><x-money :amount="$plan->priceFor(1)" class="font-titre text-3xl font-bold text-bissap"/> <span class="text-cendre">par mois</span></p>
                <p x-cloak x-show="months === 12"><x-money :amount="$plan->priceFor(12)" class="font-titre text-3xl font-bold text-bissap"/> <span class="text-cendre">par an</span></p>
            </div>
            <button type="button" class="btn-principal" @click="subscribe({{ $plan->id }})" :disabled="busy">{{ $currentPlan?->is($plan) && ! $restaurant->isOnTrial() ? 'Renouveler' : 'Choisir' }}</button>
        </section>
    @endforeach
    <p class="mt-4 text-cendre">Paiement sur la page sécurisée de Jèko. Les jours restants sont conservés. Rien n'est prélevé automatiquement : vous payez à chaque échéance.</p>
</div>
@endsection
