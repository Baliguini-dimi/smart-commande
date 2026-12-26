@extends('layouts.panel')
@section('title', 'Nouvelle commande')
@section('content')
@if($categories->isEmpty())
    <x-empty icon="carte">Aucun plat disponible. Activez un menu ou remettez des plats en vente.</x-empty>
@else
<x-data :value="$cart"/>
<div x-data="cart" class="grid gap-8 xl:grid-cols-[1fr_24rem]">
    <div>
        <label class="sr-only" for="recherche">Chercher un plat</label>
        <input id="recherche" type="search" class="champ" placeholder="Chercher un plat" x-model.debounce.150ms="search">
        @foreach($categories as $category)
            <section class="mt-6">
                <h2 class="text-xl">{{ $category->name }}</h2>
                <div class="mt-2 grid grid-cols-2 gap-2 md:grid-cols-3">
                    @foreach($category->dishes as $dish)
                        <button type="button" x-show="matches($el.dataset.nom)" data-nom="{{ $dish->name }}" @click="choose({{ $dish->id }})" class="min-h-[4.5rem] border-2 border-trait p-2.5 text-left hover:border-bissap" :class="countOf({{ $dish->id }}) && '!border-bissap'">
                            <span class="block font-semibold leading-tight">{{ $dish->name }}</span><span class="flex justify-between text-sm"><x-money :amount="$dish->price"/><strong class="text-bissap" x-show="countOf({{ $dish->id }})" x-text="'x ' + countOf({{ $dish->id }})"></strong></span>
                        </button>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
    <form class="self-start border-2 border-charbon p-4 xl:sticky xl:top-6" @submit.prevent="send()">
        <h2 class="text-2xl">Commande</h2>
        <div class="mt-3 flex gap-2">
            @foreach(array_filter(['dine_in' => 'Sur place', 'takeaway' => $restaurant->accepts_takeaway ? 'À emporter' : null, 'delivery' => $restaurant->accepts_delivery ? 'Livraison' : null]) as $type => $label)
                <button type="button" class="filtre flex-1 !px-2" :aria-pressed="(form.type === '{{ $type }}').toString()" @click="form.type = '{{ $type }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div class="mt-4 space-y-3">
            <template x-if="form.type === 'dine_in'"><div><label class="etiquette" for="table_id">Table</label><select id="table_id" class="champ" required x-model="form.table_id"><option value="">Choisir</option>@foreach($tables as $table)<option value="{{ $table->id }}">{{ $table->number }}{{ $table->zone ? ', '.$table->zone : '' }}</option>@endforeach</select></div></template>
            <template x-if="form.type !== 'dine_in'"><div class="space-y-3">
                <div><label class="etiquette" for="c-nom">Nom du client</label><input id="c-nom" class="champ" maxlength="80" x-model="form.customer_name"></div>
                <div><label class="etiquette" for="c-tel">Téléphone</label><input id="c-tel" type="tel" class="champ" maxlength="20" :required="form.type === 'delivery'" x-model="form.customer_phone"></div>
            </div></template>
            <template x-if="form.type === 'delivery'"><div class="space-y-3">
                <div><label class="etiquette" for="c-zone">Zone</label><select id="c-zone" class="champ" required x-model="form.delivery_zone_id"><option value="">Choisir</option><template x-for="zone in zones" :key="zone.id"><option :value="zone.id" x-text="zone.name + ', ' + money(zone.fee)"></option></template></select></div>
                <div><label class="etiquette" for="c-adresse">Adresse</label><input id="c-adresse" class="champ" required maxlength="255" x-model="form.delivery_address"></div>
            </div></template>
        </div>
        <p class="mt-4 text-cendre" x-show="!lines.length">Touchez un plat pour l'ajouter.</p>
        <ul class="mt-4 divide-y divide-trait">
            <template x-for="line in lines" :key="line.uid"><li class="flex items-center gap-2 py-2">
                <button type="button" class="flex h-11 w-9 items-center justify-center" @click="change(line, -1)" aria-label="Retirer un"><x-icon name="moins" class="h-5 w-5"/></button><strong x-text="line.quantity"></strong><button type="button" class="flex h-11 w-9 items-center justify-center" @click="change(line, 1)" aria-label="Ajouter un"><x-icon name="plus" class="h-5 w-5"/></button>
                <span class="min-w-0 flex-1"><span class="block font-semibold leading-tight" x-text="dishes[line.dish].name"></span><span class="block text-sm text-cendre" x-text="describe(line)"></span></span><span class="whitespace-nowrap" x-text="money(priceOf(line.dish, line.options) * line.quantity)"></span>
            </li></template>
        </ul>
        <label class="etiquette mt-3" for="c-note">Remarque</label><input id="c-note" class="champ" maxlength="300" x-model="form.client_note">
        <p class="mt-4 flex items-baseline justify-between font-semibold">Total <span class="font-titre text-3xl font-bold text-bissap" x-text="money(total)"></span></p>
        <p class="erreur" x-show="error" x-text="error" role="alert"></p>
        <button class="btn-principal mt-3 w-full" :disabled="sending || !lines.length">Envoyer en cuisine</button>
    </form>
    @include('client.dish')
</div>
@endif
@endsection
