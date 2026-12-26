@extends('layouts.guest')
@section('title', 'Mot de passe oublié')
@section('intro', 'Indiquez votre adresse e-mail pour recevoir un lien de changement.')
@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-5">@csrf
    <x-field name="email" label="Adresse e-mail" type="email" autocomplete="username" required autofocus/>
    <button class="btn-principal w-full">Recevoir le lien</button>
</form>
<a class="mt-6 inline-block py-2 font-semibold text-bissap underline" href="{{ route('login') }}">Retour à la connexion</a>
@endsection
