@extends('layouts.guest')
@section('title', 'Double authentification')
@section('intro', 'Installez une application de codes (Google Authenticator, Aegis, Microsoft Authenticator), puis scannez cette image.')
@section('content')
<img src="{{ $qrCode }}" alt="Code QR à scanner avec l'application de codes" width="220" height="220">
<p class="mt-3 text-sm text-cendre">Sans appareil photo, saisissez ce code : <span class="break-all font-semibold text-charbon">{{ trim(chunk_split($secret, 4, ' ')) }}</span></p>
<form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-6 space-y-5">@csrf
    <x-field name="code" label="Code à 6 chiffres" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus/>
    <button class="btn-principal w-full">Activer</button>
</form>
@endsection
