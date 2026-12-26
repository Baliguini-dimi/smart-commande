@extends('layouts.panel')
@section('title', 'Tables et QR')
@section('actions')<button type="button" class="btn-trait" data-imprimer><x-icon name="imprimer" class="h-5 w-5"/>Imprimer les codes</button><button type="button" class="btn-principal" data-ouvrir="table"><x-icon name="plus" class="h-5 w-5"/>Nouvelle table</button>@endsection
@section('content')
@forelse($tables as $zone => $group)
    <section class="mb-10"><h2 class="border-b-2 border-charbon pb-2 text-2xl">{{ $zone }} ({{ $group->count() }})</h2>
        <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6 print:grid-cols-3">
            @foreach($group as $table)
                <article class="break-inside-avoid border-2 border-trait p-3 text-center {{ $table->is_active ? '' : 'opacity-60' }}">
                    <h3 class="text-xl"><a class="hover:underline" href="{{ route('client.menu', [$restaurant->slug, $table->number, $table->access_code]) }}">Table {{ $table->number }}</a></h3>
                    @if($table->qr_code_path)<img src="{{ Storage::disk('public')->url($table->qr_code_path) }}" alt="Code QR de la table {{ $table->number }}" loading="lazy" width="160" height="160" class="mx-auto my-2 w-full max-w-[10rem]"><p class="hidden text-sm print:block">Scannez pour commander<br><strong>{{ $restaurant->name }}</strong></p>@endif
                    <div class="sans-impression flex flex-wrap justify-center gap-1">
                        <x-action :to="route('gerant.tables.update', $table)" method="PUT" class="!px-2">{{ $table->is_active ? 'Fermer' : 'Ouvrir' }}</x-action>
                        <x-action :to="route('gerant.tables.regenerate', $table)" method="POST" class="!px-2" :confirm="$table->qr_code_path ? 'Créer un nouveau code ? Celui qui est imprimé ne marchera plus.' : null">{{ $table->qr_code_path ? 'Nouveau code' : 'Créer le code' }}</x-action>
                        <x-action :to="route('gerant.tables.destroy', $table)" method="DELETE" class="!border-transparent !px-2" :confirm="'Supprimer la table '.$table->number.' ? Son code QR ne marchera plus.'"><x-icon name="corbeille" class="h-5 w-5"/><span class="sr-only">Supprimer la table {{ $table->number }}</span></x-action>
                    </div>
                </article>
            @endforeach
        </div></section>
@empty<x-empty icon="table">Ajoutez vos tables : chacune reçoit son code QR à imprimer.</x-empty>@endforelse
<x-sheet id="table" title="Nouvelle table"><form method="POST" action="{{ route('gerant.tables.store') }}" class="space-y-4">@csrf<x-field name="number" label="Numéro ou nom" required maxlength="50"/><x-field name="zone" label="Zone (facultatif)" placeholder="Terrasse" maxlength="100"/><button class="btn-principal w-full">Créer la table et son code</button></form></x-sheet>
@endsection
