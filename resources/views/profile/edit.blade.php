@extends('layouts.panel')
@section('title', 'Mon profil')
@section('content')
<div class="max-w-xl space-y-12">
    <section>
        <h2 class="text-2xl">Coordonnées</h2>
        @if(session('status') === 'profile-updated')<p class="mt-2 font-semibold text-feuille" role="status">Modifications enregistrées.</p>@endif
        <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">@csrf @method('PATCH')
            <x-field name="name" label="Nom" :value="$user->name" autocomplete="name" required/>
            <x-field name="email" label="Adresse e-mail" type="email" :value="$user->email" autocomplete="username" required/>
            <x-field name="current_password" id="mail-mdp" label="Mot de passe actuel" type="password" autocomplete="current-password" hint="Seulement pour changer l'adresse e-mail"/>
            <button class="btn-principal">Enregistrer</button>
        </form>
    </section>
    <section>
        <h2 class="text-2xl">Mot de passe</h2>
        @if(session('status') === 'password-updated')<p class="mt-2 font-semibold text-feuille" role="status">Mot de passe changé.</p>@endif
        <form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-4">@csrf @method('PUT')
            @foreach(['current_password' => ['Mot de passe actuel', 'current-password'], 'password' => ['Nouveau mot de passe', 'new-password'], 'password_confirmation' => ['Répéter le nouveau', 'new-password']] as $name => [$label, $autocomplete])
                <div><label class="etiquette" for="mdp-{{ $name }}">{{ $label }}</label><input id="mdp-{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" class="champ" required>@if($error = $errors->updatePassword->first($name))<p class="erreur">{{ $error }}</p>@endif</div>
            @endforeach
            <button class="btn-principal">Changer</button>
        </form>
    </section>
    <section>
        <h2 class="text-2xl">Double authentification</h2>
        @if(! $user->two_factor_confirmed_at)
            <p class="mt-2">En plus du mot de passe, un code de votre téléphone est demandé à la connexion.</p><a class="btn-trait mt-4" href="{{ route('two-factor.setup') }}">Activer</a>
        @elseif($user->role->isPlatform())<p class="mt-2">Active. Elle est obligatoire pour les comptes de la plateforme.</p>
        @else
            <p class="mt-2">Active.</p>
            <form method="POST" action="{{ route('two-factor.destroy') }}" class="mt-4 space-y-4">@csrf @method('DELETE')<div><label class="etiquette" for="2fa-mdp">Mot de passe actuel, pour la retirer</label><input id="2fa-mdp" name="current_password" type="password" autocomplete="current-password" class="champ" required>@if($error = $errors->twoFactor->first('current_password'))<p class="erreur">{{ $error }}</p>@endif</div><button class="btn-trait">Retirer</button></form>
        @endif
    </section>
    @if(! $user->restaurant_id || $user->ownedRestaurant)
    <section class="border-t-2 border-charbon pt-6">
        <h2 class="text-2xl">Supprimer mon compte</h2>
        <p class="mt-2 text-cendre">Définitif. Un compte propriétaire lié à des ventes ne peut pas être supprimé ici.</p>
        <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 space-y-4" data-confirmer="Supprimer définitivement votre compte ?">@csrf @method('DELETE')<div><label class="etiquette" for="sup-mdp">Mot de passe</label><input id="sup-mdp" name="password" type="password" autocomplete="current-password" class="champ" required>@if($error = $errors->userDeletion->first('password'))<p class="erreur">{{ $error }}</p>@endif</div><button class="btn border-2 border-piment text-piment">Supprimer mon compte</button></form>
    </section>
    @endif
</div>
@endsection
