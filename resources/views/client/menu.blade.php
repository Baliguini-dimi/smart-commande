@extends('layouts.base')
@section('title', 'Commander chez '.$restaurant->name)
@section('body-class', 'bg-blanc')

@section('body')
<x-data :value="$cart"/>
<div x-data="cart" class="pb-28 lg:pb-0">
    <header class="voile text-blanc">
        @if($restaurant->cover)<img src="{{ $restaurant->smallCoverUrl() }}" alt="">@endif
        <div class="cadre flex items-end justify-between gap-4 py-5">
            <div>
                @unless($table)<a href="{{ route('public.restaurant', $restaurant->slug) }}" class="inline-block py-1 text-sm underline underline-offset-4">Retour à la page du restaurant</a>@endunless
                <h1 class="text-3xl md:text-4xl">{{ $restaurant->name }}</h1>
                <p class="mt-1 text-lg font-semibold text-banane">{{ $table ? 'Table '.$table->number : 'À emporter ou en livraison' }}</p>
            </div>
            @if($table)
                <button type="button" class="btn border-2 border-blanc" @click="call()"><x-icon name="cloche" class="h-5 w-5"/>Appeler</button>
            @endif
        </div>
    </header>

    <p x-cloak x-show="notice" x-text="notice" role="status" class="bg-feuille px-4 py-3 font-semibold text-blanc"></p>

    <div class="cadre lg:grid lg:grid-cols-[1fr_24rem] lg:gap-12">
        <main id="contenu">
            <nav class="sticky top-0 z-20 -mx-4 border-b-2 border-charbon bg-blanc md:mx-0" aria-label="Catégories">
                <div class="flex items-center gap-2 px-4 pt-3 md:px-0">
                    <label class="sr-only" for="recherche">Chercher un plat</label>
                    <input id="recherche" type="search" class="champ" placeholder="Chercher un plat" x-model.debounce.150ms="search">
                </div>
                <div class="flex gap-5 overflow-x-auto px-4 md:px-0">
                    @foreach($categories as $category)
                        <a href="#categorie-{{ $category->id }}" class="shrink-0 py-3 font-semibold hover:text-bissap">{{ $category->name }}</a>
                    @endforeach
                </div>
            </nav>

            @foreach($categories as $category)
                <section id="categorie-{{ $category->id }}" class="scroll-mt-32 pt-8">
                    <h2 class="text-3xl">{{ $category->name }}</h2>
                    <ul class="mt-2 divide-y divide-trait">
                        @foreach($category->dishes as $dish)
                            <li x-show="matches($el.dataset.nom)" data-nom="{{ $dish->name }}">
                                <button type="button" class="flex w-full items-center gap-4 py-4 text-left" @click="choose({{ $dish->id }})">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-lg font-semibold leading-snug">{{ $dish->name }}</span>
                                        @if($dish->description)<span class="mt-0.5 block text-cendre">{{ Str::limit($dish->description, 80) }}</span>@endif
                                        <x-money :amount="$dish->price" class="mt-1 block font-semibold text-bissap"/>
                                    </span>
                                    <span class="relative shrink-0">
                                        @if($dish->image)<span class="photo block h-24 w-24"><img src="{{ $dish->smallImageUrl() }}" alt="" loading="lazy" width="96" height="96"></span>@endif
                                        <span class="{{ $dish->image ? 'absolute -bottom-2 -right-2' : '' }} flex h-10 w-10 items-center justify-center rounded-full bg-banane font-bold text-charbon">
                                            <span x-show="!countOf({{ $dish->id }})"><x-icon name="plus" class="h-5 w-5"/></span><span x-cloak x-show="countOf({{ $dish->id }})" x-text="countOf({{ $dish->id }})"></span>
                                        </span>
                                    </span>
                                    <span class="sr-only">Ajouter {{ $dish->name }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </main>

        <aside class="hidden lg:block">
            <div class="sticky top-0 max-h-screen overflow-y-auto py-8">@include('client.cart', ['prefix' => 'cote'])</div>
        </aside>
    </div>

    <div x-cloak x-show="count" class="fixed inset-x-0 bottom-0 z-30 border-t-2 border-charbon bg-blanc p-3 pb-[max(.75rem,env(safe-area-inset-bottom))] lg:hidden">
        <button type="button" class="btn-principal w-full justify-between text-lg" @click="$refs.cart.showModal()">
            <span class="flex items-center gap-2"><x-icon name="panier"/><span x-text="count + (count > 1 ? ' articles' : ' article')"></span></span><span x-text="money(total)"></span>
        </button>
    </div>

    <dialog x-ref="cart" class="feuille" aria-label="Votre commande">
        <button type="button" class="absolute right-2 top-2 flex h-11 w-11 items-center justify-center" @click="$refs.cart.close()" aria-label="Fermer"><x-icon name="croix"/></button>
        <div class="p-5">@include('client.cart', ['prefix' => 'mobile'])</div>
    </dialog>
    @include('client.dish')
</div>
@endsection
