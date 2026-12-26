@extends('layouts.panel')
@section('title', $restaurant ? 'Restaurant' : 'Créer mon restaurant')
@section('actions')@if($restaurant?->hasActiveSubscription())<a class="btn-trait" href="{{ route('public.restaurant', $restaurant->slug) }}"><x-icon name="oeil" class="h-5 w-5"/>Voir la page publique</a>@endif @endsection
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('gerant.restaurant.update') }}" class="grid max-w-4xl gap-5 md:grid-cols-2">@csrf @method('PUT')
    <x-field name="name" label="Nom du restaurant" :value="$restaurant?->name" required maxlength="100"/>
    <x-field name="phone" label="Téléphone" type="tel" :value="$restaurant?->phone" maxlength="20"/>
    <x-field name="address" label="Adresse ou repère" :value="$restaurant?->address" maxlength="255"/>
    <x-field name="city" label="Commune ou ville" :value="$restaurant?->city" maxlength="80"/>
    <x-field name="opening_hours" label="Horaires" :value="$restaurant?->opening_hours" placeholder="Tous les jours, 11 h à 23 h" maxlength="150" class="md:col-span-2"/>
    <x-field name="description" label="Présentation courte" type="textarea" rows="2" :value="$restaurant?->description" maxlength="300" class="md:col-span-2"/>
    <x-field name="story" label="Histoire de la maison (facultatif)" type="textarea" rows="5" :value="$restaurant?->story" maxlength="3000" class="md:col-span-2"/>
    <x-field name="cover" label="Grande photo d'accueil" type="file" accept="image/jpeg,image/png,image/webp" hint="5 Mo au plus"/>
    <x-field name="logo" label="Logo" type="file" accept="image/jpeg,image/png,image/webp" hint="2 Mo au plus"/>
    <fieldset class="md:col-span-2"><legend class="etiquette">Services</legend>
        @foreach(array_filter(['is_taking_orders' => $restaurant ? 'Prendre des commandes en ce moment (décochez pour faire une pause)' : null, 'accepts_takeaway' => 'Commandes à emporter', 'accepts_delivery' => 'Livraison', 'accepts_reservations' => 'Réservations en ligne']) as $flag => $label)
            <label class="flex min-h-[2.75rem] items-center gap-3"><input type="checkbox" name="{{ $flag }}" value="1" class="h-5 w-5 border-2 border-charbon text-bissap focus:ring-bissap" @checked(old($flag, $restaurant?->$flag))>{{ $label }}</label>
        @endforeach
    </fieldset>
    <button class="btn-principal md:col-span-2 md:justify-self-start">{{ $restaurant ? 'Enregistrer' : 'Créer mon restaurant' }}</button>
</form>
@if($restaurant?->accepts_delivery)
<section class="mt-12 max-w-4xl"><h2 class="text-2xl">Zones de livraison</h2>
    <ul class="mt-2 divide-y divide-trait border-y-2 border-charbon">@forelse($zones as $zone)<li class="flex items-center justify-between py-2"><span>{{ $zone->name }}, <x-money :amount="$zone->fee" class="font-semibold"/></span><x-action :to="route('gerant.zones.destroy', $zone)" method="DELETE" confirm="Supprimer cette zone ?">Supprimer</x-action></li>@empty<li class="py-3 text-cendre">Ajoutez au moins une zone pour recevoir des livraisons.</li>@endforelse</ul>
    <form method="POST" action="{{ route('gerant.zones.store') }}" class="mt-4 grid items-end gap-3 sm:grid-cols-[1fr_10rem_auto]">@csrf<x-field name="name" id="zone-nom" label="Zone" placeholder="Cocody" required maxlength="80"/><x-field name="fee" label="Frais (FCFA)" type="number" min="0" inputmode="numeric" required/><button class="btn-trait">Ajouter</button></form>
</section>@endif
@endsection
