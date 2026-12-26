@extends('layouts.panel')
@section('title', $menu->name)
@section('actions')<a class="btn-trait" href="{{ route('gerant.menus.index') }}">Tous les menus</a><button type="button" class="btn-principal" data-ouvrir="categorie"><x-icon name="plus" class="h-5 w-5"/>Catégorie</button>@endsection
@section('content')
@forelse($menu->categories as $category)
    <section class="mb-10">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-charbon pb-2"><h2 class="text-2xl">{{ $category->name }}</h2>
            <div class="flex gap-2"><button type="button" class="btn-principal btn-petit" data-ouvrir="plat-nouveau-{{ $category->id }}">Ajouter un plat</button><x-action :to="route('gerant.categories.destroy', $category)" method="DELETE" class="!border-transparent !px-2" confirm="Supprimer cette catégorie et ses plats ?"><x-icon name="corbeille" class="h-5 w-5"/><span class="sr-only">Supprimer {{ $category->name }}</span></x-action></div></div>
        <ul class="divide-y divide-trait">
            @forelse($category->dishes as $dish)
                <li class="flex items-center gap-4 py-3">
                    <span class="photo flex h-16 w-16 shrink-0 items-center justify-center text-cendre">@if($dish->image)<img src="{{ $dish->thumbImageUrl() }}" alt="" loading="lazy" width="64" height="64">@else<x-icon name="marmite"/>@endif</span>
                    <div class="min-w-0 flex-1"><p class="font-semibold">{{ $dish->name }}</p><p class="text-sm"><x-money :amount="$dish->price"/>@if($dish->optionGroups->isNotEmpty())<span class="ml-2 text-cendre">Choix : {{ $dish->optionGroups->pluck('name')->join(', ') }}</span>@endif</p>@unless($dish->is_available)<p class="text-sm font-semibold text-piment">En rupture</p>@endunless</div>
                    <div class="flex flex-wrap justify-end gap-1"><x-action :to="route('gerant.dishes.toggle', $dish)">{{ $dish->is_available ? 'Rupture' : 'Remettre' }}</x-action><button type="button" class="btn-trait btn-petit" data-ouvrir="plat-{{ $dish->id }}">Modifier</button></div>
                </li>
            @empty<li class="py-4 text-cendre">Aucun plat dans cette catégorie.</li>@endforelse
        </ul>
    </section>
    <x-sheet :id="'plat-nouveau-'.$category->id" :title="'Ajouter dans '.$category->name">@include('gerant.menus.dish-form', ['dish' => null])</x-sheet>
    @foreach($category->dishes as $dish)
        <x-sheet :id="'plat-'.$dish->id" :title="$dish->name">
            @include('gerant.menus.dish-form')
            <section class="mt-8 border-t-2 border-charbon pt-4"><h3 class="text-xl">Choix proposés au client</h3>
                @foreach($dish->optionGroups as $group)<div class="flex items-start justify-between gap-3 border-b border-trait py-2"><p><strong>{{ $group->name }}</strong>{{ $group->min_choices ? ' (obligatoire)' : '' }}<br><span class="text-sm text-cendre">{{ $group->options->map(fn ($option) => $option->name.($option->extra_price ? ' +'.$option->extra_price.' F' : ''))->join(', ') }}</span></p><x-action :to="route('gerant.options.destroy', $group)" method="DELETE" confirm="Supprimer ce choix ?">Retirer</x-action></div>@endforeach
                <details class="mt-3"><summary class="cursor-pointer py-2 font-semibold text-bissap">Ajouter un choix</summary>
                    <form method="POST" action="{{ route('gerant.dishes.options.store', $dish) }}" class="mt-2 space-y-3" x-data="choices">@csrf
                        <x-field name="name" :id="'choix-'.$dish->id" label="Nom du choix" placeholder="Accompagnement, piment" required maxlength="80"/>
                        <div class="grid grid-cols-2 gap-3"><x-field name="min_choices" :id="'min-'.$dish->id" label="Minimum" type="number" min="0" max="10" value="0" required/><x-field name="max_choices" :id="'max-'.$dish->id" label="Maximum" type="number" min="1" max="10" value="1" required/></div>
                        <template x-for="(row, index) in rows" :key="index"><div class="grid grid-cols-[1fr_7rem] gap-2"><input class="champ" :name="'options[' + index + '][name]'" placeholder="Alloco" aria-label="Nom de l'option" required maxlength="80"><input class="champ" type="number" min="0" :name="'options[' + index + '][extra_price]'" placeholder="+ 0 F" aria-label="Supplément en FCFA"></div></template>
                        <button type="button" class="btn-discret" @click="rows.push({})" x-show="rows.length < 20">Une option de plus</button><button class="btn-trait w-full">Enregistrer ce choix</button>
                    </form></details>
            </section>
            <div class="mt-6"><x-action :to="route('gerant.dishes.destroy', $dish)" method="DELETE" class="w-full !border-piment !text-piment" :confirm="'Supprimer '.$dish->name.' ? Les ventes passées sont conservées.'">Supprimer le plat</x-action></div>
        </x-sheet>
    @endforeach
@empty<x-empty icon="carte">Commencez par une catégorie, par exemple « Grillades » ou « Boissons ».</x-empty>@endforelse
<x-sheet id="categorie" title="Nouvelle catégorie"><form method="POST" action="{{ route('gerant.menus.categories.store', $menu) }}" class="space-y-4">@csrf<x-field name="name" label="Nom" required maxlength="100"/><button class="btn-principal w-full">Ajouter</button></form></x-sheet>
@endsection
