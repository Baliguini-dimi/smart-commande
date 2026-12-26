@extends('layouts.panel')
@section('title', 'Carte')
@section('actions')<button type="button" class="btn-principal" data-ouvrir="menu"><x-icon name="plus" class="h-5 w-5"/>Nouveau menu</button>@endsection
@section('content')
@forelse($menus as $menu)
    <article class="flex flex-wrap items-center justify-between gap-4 border-b border-trait py-5 first:border-t-2 first:border-t-charbon">
        <div><h2 class="text-2xl"><a class="hover:text-bissap hover:underline" href="{{ route('gerant.menus.show', $menu) }}">{{ $menu->name }}</a></h2><p class="text-cendre">{{ $menu->categories->count() }} catégories, {{ $menu->categories->sum(fn ($category) => $category->dishes->count()) }} plats. <strong class="{{ $menu->is_active ? 'text-feuille' : 'text-piment' }}">{{ $menu->is_active ? 'Visible par les clients' : 'Caché' }}</strong></p></div>
        <div class="flex flex-wrap gap-2"><a class="btn-principal btn-petit" href="{{ route('gerant.menus.show', $menu) }}">Modifier les plats</a><x-action :to="route('gerant.menus.update', $menu)" method="PUT">{{ $menu->is_active ? 'Cacher' : 'Afficher' }}</x-action><x-action :to="route('gerant.menus.destroy', $menu)" method="DELETE" class="!border-piment !text-piment" confirm="Supprimer ce menu, ses catégories et ses plats ? Les ventes passées sont conservées.">Supprimer</x-action></div>
    </article>
@empty<x-empty icon="carte">Créez un premier menu, par exemple « Carte » ou « Menu du midi », puis ajoutez-y vos plats.</x-empty>@endforelse
<x-sheet id="menu" title="Nouveau menu"><form method="POST" action="{{ route('gerant.menus.store') }}" class="space-y-4">@csrf<x-field name="name" label="Nom du menu" required maxlength="100"/><x-field name="description" label="Description (facultatif)" maxlength="255"/><button class="btn-principal w-full">Créer le menu</button></form></x-sheet>
@endsection
