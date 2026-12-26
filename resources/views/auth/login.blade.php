@extends('layouts.guest')
@section('title', 'Se connecter')
@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-5">@csrf
    <x-field name="email" label="Adresse e-mail" type="email" autocomplete="username" required autofocus/>
    <x-field name="password" label="Mot de passe" type="password" autocomplete="current-password" required/>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="flex min-h-[2.75rem] items-center gap-3"><input type="checkbox" name="remember" class="h-5 w-5 border-2 border-charbon text-bissap focus:ring-bissap">Rester connecté</label>
        <a class="py-2 font-semibold text-bissap underline" href="{{ route('password.request') }}">Mot de passe oublié</a>
    </div>
    <button class="btn-principal w-full">Se connecter</button>
</form>
<p class="mt-8 border-t border-trait pt-5">Vous avez un restaurant ? <a class="font-semibold text-bissap underline" href="{{ route('register') }}">Ouvrir un compte</a></p>
@endsection
