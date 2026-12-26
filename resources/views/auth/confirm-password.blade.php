@extends('layouts.guest')
@section('title', 'Confirmez votre mot de passe')
@section('intro', 'Cette partie est protégée.')
@section('content')
<form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">@csrf
    <x-field name="password" label="Mot de passe" type="password" autocomplete="current-password" required autofocus/>
    <button class="btn-principal w-full">Continuer</button>
</form>
@endsection
