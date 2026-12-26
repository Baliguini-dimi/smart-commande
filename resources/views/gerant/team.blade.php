@extends('layouts.panel')
@section('title', 'Équipe')
@section('actions')<button type="button" class="btn-principal" data-ouvrir="ajout"><x-icon name="plus" class="h-5 w-5"/>Ajouter une personne</button>@endsection
@section('content')
<ul class="divide-y divide-trait border-y-2 border-charbon">
    @foreach($members as $member)
        <li class="flex flex-wrap items-center justify-between gap-3 py-4 {{ $member->is_active ? '' : 'text-cendre' }}">
            <div class="min-w-0"><p class="text-lg font-semibold">{{ $member->name }}</p><p class="break-all text-sm text-cendre">{{ $member->email }}{{ $member->phone ? ', '.$member->phone : '' }}</p></div>
            @if(in_array($member->role, $roles, true))
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('gerant.team.update', $member) }}" class="flex gap-2">@csrf @method('PATCH')
                        <label class="sr-only" for="role-{{ $member->id }}">Rôle de {{ $member->name }}</label>
                        <select id="role-{{ $member->id }}" name="role" class="champ !w-auto" data-envoi-auto>@foreach($roles as $role)<option value="{{ $role->value }}" @selected($member->role === $role)>{{ $role->label() }}</option>@endforeach</select>
                    </form>
                    <x-action :to="route('gerant.team.update', $member)" :fields="['is_active' => $member->is_active ? 0 : 1]" :confirm="$member->is_active ? 'Bloquer l\'accès de '.$member->name.' ?' : null">{{ $member->is_active ? 'Bloquer' : 'Réactiver' }}</x-action>
                </div>
            @else<span class="font-semibold">{{ $member->role->label() }}</span>@endif
        </li>
    @endforeach
</ul>
<section class="mt-10 max-w-3xl">
    <h2 class="text-2xl">Qui peut faire quoi</h2>
    <dl class="mt-3 space-y-2">
        <div><dt class="inline font-semibold">Gérant :</dt> <dd class="inline">carte, tables, équipe, caisse, statistiques et remboursements.</dd></div>
        <div><dt class="inline font-semibold">Caissier :</dt> <dd class="inline">encaisse, ouvre et clôture la caisse, annule une commande non payée.</dd></div>
        <div><dt class="inline font-semibold">Serveur :</dt> <dd class="inline">prend les commandes, les sert et répond aux appels. Il n'encaisse pas.</dd></div>
        <div><dt class="inline font-semibold">Cuisine :</dt> <dd class="inline">voit les plats à préparer et signale les ruptures. Les montants restent cachés.</dd></div>
    </dl>
</section>
<x-sheet id="ajout" title="Ajouter une personne">
    <form method="POST" action="{{ route('gerant.team.store') }}" class="space-y-4">@csrf
        <x-field name="name" label="Nom" required/>
        <x-field name="email" label="Adresse e-mail" type="email" required/>
        <x-field name="phone" label="Téléphone (facultatif)" type="tel"/>
        <x-field name="role" label="Rôle" type="select" required>@foreach($roles as $role)<option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>@endforeach</x-field>
        <x-field name="password" label="Mot de passe de départ" type="password" autocomplete="new-password" required hint="À changer par la personne depuis Mon profil."/>
        <button class="btn-principal w-full">Créer le compte</button>
    </form>
</x-sheet>
@endsection
