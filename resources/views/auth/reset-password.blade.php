@extends('layouts.guest')
@section('title', 'Nouveau mot de passe')
@section('content')
<form method="POST" action="{{ route('password.store') }}" class="space-y-5">@csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <x-field name="email" label="Adresse e-mail" type="email" :value="$request->email" autocomplete="username" required/>
    <x-field name="password" label="Nouveau mot de passe" type="password" autocomplete="new-password" required/>
    <x-field name="password_confirmation" label="Répéter le mot de passe" type="password" autocomplete="new-password" required/>
    <button class="btn-principal w-full">Changer le mot de passe</button>
</form>
@endsection
