@extends('layouts.base')
@section('title', $restaurant->name)
@section('body')
<main id="contenu" class="flex min-h-screen flex-col justify-center bg-bissap px-6 text-blanc">
    <img src="/brand/logo-light.svg" alt="Au Grin" width="186" height="100">
    <h1 class="mt-8 text-4xl">{{ $restaurant->name }} ne prend pas de commande ici pour le moment</h1>
    <p class="mt-4 text-lg">Adressez-vous directement au personnel.@if($restaurant->phone) Vous pouvez aussi appeler le <a class="font-semibold underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $restaurant->phone) }}">{{ $restaurant->phone }}</a>.@endif</p>
</main>
@endsection
