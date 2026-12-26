@extends('layouts.guest')
@section('title', 'Ouvrir un compte restaurant')
@section('intro', 'Pour le propriétaire. Les comptes des employés se créent ensuite depuis le tableau de bord.')
@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-5">@csrf
    <x-field name="name" label="Votre nom" autocomplete="name" required autofocus/>
    <x-field name="email" label="Adresse e-mail" type="email" autocomplete="username" required/>
    <x-field name="password" label="Mot de passe" type="password" autocomplete="new-password" required hint="8 caractères au moins"/>
    <x-field name="password_confirmation" label="Répéter le mot de passe" type="password" autocomplete="new-password" required/>
    <button class="btn-principal w-full">Créer le compte</button>
</form>
<p class="mt-8 border-t border-trait pt-5">Déjà inscrit ? <a class="font-semibold text-bissap underline" href="{{ route('login') }}">Se connecter</a></p>
@endsection
