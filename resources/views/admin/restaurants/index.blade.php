@extends('layouts.panel')
@section('title', 'Restaurants')
@section('content')
<ul class="divide-y divide-trait border-y-2 border-charbon">
@forelse($restaurants as $restaurant)
    <li class="grid gap-3 py-5 lg:grid-cols-[1.4fr_1fr_auto] lg:items-center">
        <div><h2 class="text-xl">{{ $restaurant->name }}</h2><p class="break-words text-sm text-cendre">{{ implode(', ', array_filter([$restaurant->city, $restaurant->user?->name, $restaurant->user?->email])) }}@if($restaurant->phone)<br>{{ $restaurant->phone }}@endif</p></div>
        <div><p class="font-semibold {{ $restaurant->is_active && $restaurant->hasActiveSubscription() ? 'text-feuille' : 'text-piment' }}">{{ ! $restaurant->is_active ? 'Suspendu' : ($restaurant->hasActiveSubscription() ? 'Ouvert' : 'Sans abonnement') }}</p><p class="text-sm text-cendre">{{ $restaurant->isOnTrial() ? 'Essai, ' : '' }}{{ $restaurant->plan?->name ?? 'Aucun forfait' }}{{ $restaurant->subscription_expires_at ? ', expire le '.$restaurant->subscription_expires_at->format('d/m/Y') : '' }}. {{ number_format($restaurant->orders_count, 0, ',', "\u{00A0}") }} commandes. Paiement en ligne {{ $restaurant->paystack_subaccount ? 'ouvert' : 'fermé' }}</p></div>
        @can('platform.manage')<div class="flex flex-wrap gap-2"><button type="button" class="btn-principal btn-petit" data-ouvrir="abonner-{{ $restaurant->id }}">Enregistrer un paiement</button><button type="button" class="btn-trait btn-petit" data-ouvrir="compte-{{ $restaurant->id }}">Paiement en ligne</button><x-action :to="route('admin.restaurants.toggle', $restaurant)" :confirm="$restaurant->is_active ? 'Suspendre '.$restaurant->name.' ? Ses clients ne pourront plus commander.' : null">{{ $restaurant->is_active ? 'Suspendre' : 'Rouvrir' }}</x-action></div>
        <x-sheet :id="'abonner-'.$restaurant->id" :title="'Abonnement de '.$restaurant->name"><form method="POST" action="{{ route('admin.restaurants.subscribe', $restaurant) }}" class="space-y-4">@csrf
            <x-field name="plan_id" :id="'plan-'.$restaurant->id" label="Forfait" type="select">@foreach($plans as $plan)<option value="{{ $plan->id }}" @selected($restaurant->plan_id === $plan->id)>{{ $plan->name }}, {{ $plan->price_monthly }} F par mois, {{ $plan->priceFor(12) }} F pour 12 mois</option>@endforeach</x-field>
            <x-field name="months" :id="'mois-'.$restaurant->id" label="Nombre de mois" type="number" min="1" max="12" value="1" required/><x-field name="payment_ref" :id="'ref-'.$restaurant->id" label="Référence du paiement reçu" required maxlength="100"/><button class="btn-principal w-full">Activer l'abonnement</button></form></x-sheet>
        <x-sheet :id="'compte-'.$restaurant->id" :title="'Paiement en ligne de '.$restaurant->name"><form method="POST" action="{{ route('admin.restaurants.paymentAccount', $restaurant) }}" class="space-y-4">@csrf @method('PUT')
            <p>Créez d'abord le sous-compte du restaurant dans Paystack, avec 0 % pour la plateforme. Collez ensuite son code ici. Champ vide : les clients paient sur place.</p>
            <x-field name="paystack_subaccount" :id="'code-'.$restaurant->id" label="Code du sous-compte" :value="$restaurant->paystack_subaccount" placeholder="ACCT_..." maxlength="60" autocomplete="off"/><button class="btn-principal w-full">Enregistrer</button></form></x-sheet>@endcan
    </li>
@empty<li class="py-6 text-cendre">Aucun restaurant inscrit.</li>@endforelse
</ul>
@include('gerant.pagination', ['pages' => $restaurants])
@endsection
