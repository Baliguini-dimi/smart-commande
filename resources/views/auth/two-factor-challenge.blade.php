@extends('layouts.guest')
@section('title', 'Entrez votre code')
@section('intro', 'Ouvrez votre application de codes. Sans téléphone, utilisez un code de secours.')
@section('content')
<form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-5">@csrf
    <x-field name="code" label="Code" autocomplete="one-time-code" maxlength="20" required autofocus/>
    <button class="btn-principal w-full">Continuer</button>
</form>
<form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn-discret">Changer de compte</button></form>
@endsection
