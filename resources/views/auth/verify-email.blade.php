@extends('layouts.guest')
@section('title', 'Vérifiez votre adresse')
@section('intro', 'Ouvrez le lien reçu par e-mail pour confirmer votre adresse.')
@section('content')
<form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn-principal w-full">Renvoyer le lien</button></form>
<form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn-discret">Se déconnecter</button></form>
@endsection
