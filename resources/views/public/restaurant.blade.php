@extends('layouts.public')
@section('title', $restaurant->name)
@section('description', Str::limit($restaurant->description ?: $restaurant->name.' sur Au Grin', 155))
@php $tel = preg_replace('/[^0-9+]/', '', (string) $restaurant->phone); @endphp

@section('nav')
    @if($restaurant->story)<a class="py-2 hover:text-banane" href="#histoire">La maison</a>@endif
    <a class="py-2 hover:text-banane" href="#carte">La carte</a>
    @if($gallery->isNotEmpty())<a class="py-2 hover:text-banane" href="#photos">Photos</a>@endif
    @if($restaurant->accepts_reservations)<a class="py-2 hover:text-banane" href="#reserver">Réserver</a>@endif
    @if($restaurant->acceptsRemoteOrders())<a class="btn-banane" href="{{ route('public.menu', $restaurant->slug) }}">Commander</a>@endif
@endsection

@section('content')
<section class="voile flex min-h-[88svh] items-end text-blanc md:min-h-screen">
    @if($restaurant->cover)
        <img src="{{ $restaurant->coverUrl() }}" srcset="{{ $restaurant->smallCoverUrl() }} 480w, {{ $restaurant->coverUrl() }} 1200w" sizes="100vw" alt="" fetchpriority="high">
    @endif
    <div class="cadre pb-14 pt-36 md:pb-24">
        <h1 class="max-w-3xl text-5xl md:text-7xl">{{ $restaurant->name }}</h1>
        @if($restaurant->description)<p class="mt-5 max-w-xl text-lg md:text-xl">{{ $restaurant->description }}</p>@endif
        <ul class="mt-6 flex flex-wrap gap-x-8 gap-y-2 font-semibold">
            @if($restaurant->address)<li class="flex items-center gap-2"><x-icon name="lieu" class="h-5 w-5 text-banane"/>{{ $restaurant->address }}{{ $restaurant->city ? ', '.$restaurant->city : '' }}</li>@endif
            @if($restaurant->opening_hours)<li class="flex items-center gap-2"><x-icon name="horloge" class="h-5 w-5 text-banane"/>{{ $restaurant->opening_hours }}</li>@endif
        </ul>
        <div class="mt-8 flex flex-wrap gap-3">
            @if($restaurant->acceptsRemoteOrders())
                <a class="btn-banane" href="{{ route('public.menu', $restaurant->slug) }}">Commander <x-icon name="fleche" class="h-5 w-5"/></a>
            @endif
            @if($tel)
                <a class="btn border-2 border-blanc hover:bg-blanc hover:text-charbon" href="tel:{{ $tel }}"><x-icon name="telephone" class="h-5 w-5"/>{{ $restaurant->phone }}</a>
            @endif
        </div>
    </div>
</section>

@if($restaurant->story)
    @php $storyPhoto = $featured->skip(1)->first() ?? $featured->first(); @endphp
    <section id="histoire" class="scroll-mt-16 overflow-hidden bg-charbon text-blanc md:grid md:grid-cols-2">
        <div class="relative min-h-[18rem] overflow-hidden md:min-h-[34rem]" data-entree="gauche">
            @if($storyPhoto)<img src="{{ $storyPhoto->imageUrl() }}" alt="{{ $storyPhoto->name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover" data-parallaxe>@endif
        </div>
        <div class="px-4 py-14 md:self-center md:px-16" data-entree="droite">
            <h2 class="titre-section">La maison</h2>
            <div class="mt-6 max-w-prose space-y-4 text-lg text-trait">
                @foreach(preg_split('/\R{2,}/', $restaurant->story) as $paragraph)<p>{{ $paragraph }}</p>@endforeach
            </div>
        </div>
    </section>
@endif

@if($featured->isNotEmpty())
    <section class="py-section">
        <div class="cadre">
            <h2 class="titre-section">Les plats de la maison</h2>
            <div class="rangee mt-10" tabindex="0" role="group" aria-label="Plats de la maison, faire glisser">
                @foreach($featured as $dish)
                    <figure class="w-[72vw] max-w-[20rem] {{ $loop->even ? 'md:mt-10' : '' }}">
                        <div class="photo aspect-[4/5]"><img src="{{ $dish->smallImageUrl() }}" alt="" loading="lazy" width="480" height="600"></div>
                        <figcaption class="mt-3">
                            <span class="ligne-prix text-lg font-semibold">{{ $dish->name }}<i></i><x-money :amount="$dish->price" class="text-bissap"/></span>
                            <span class="mt-1 block text-cendre">{{ Str::limit($dish->description, 90) }}</span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif

<section id="carte" class="scroll-mt-16 bg-brume py-section">
    <div class="cadre">
        <h2 class="titre-section">La carte</h2>
        <div class="mt-10 gap-12 md:columns-2 lg:columns-3">
            @forelse($categories as $category)
                <div class="mb-10 break-inside-avoid">
                    <h3 class="border-b-2 border-charbon pb-2 text-2xl">{{ $category->name }}</h3>
                    <ul>
                        @foreach($category->dishes as $dish)
                            <li class="py-2.5">
                                <span class="ligne-prix font-semibold">{{ $dish->name }}<i></i><x-money :amount="$dish->price" class="text-bissap"/></span>
                                @if($dish->description)<span class="block text-sm text-cendre">{{ $dish->description }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-lg">La carte sera bientôt en ligne.</p>
            @endforelse
        </div>
        @if($restaurant->acceptsRemoteOrders())
            <a class="btn-principal mt-4" href="{{ route('public.menu', $restaurant->slug) }}">Commander dans la carte</a>
        @endif
    </div>
</section>

@if($gallery->isNotEmpty())
    <section id="photos" class="scroll-mt-16 py-section" data-galerie>
        <div class="cadre">
            <h2 class="titre-section">En photos</h2>
            <div class="mt-8 flex gap-2 overflow-x-auto pb-2" role="group" aria-label="Filtrer les photos">
                <button type="button" class="filtre" data-filtre="" aria-pressed="true">Toutes</button>
                @foreach($gallery as $group)
                    <button type="button" class="filtre" data-filtre="{{ $loop->index }}" aria-pressed="false">{{ $group['name'] }}</button>
                @endforeach
            </div>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-1 md:grid-cols-4" data-entree="zoom">
            @foreach($gallery as $group)
                @foreach($group['dishes'] as $dish)
                    <figure class="photo group relative aspect-square" data-groupe="{{ $loop->parent->index }}">
                        <img src="{{ $dish->smallImageUrl() }}" alt="{{ $dish->name }}" loading="lazy" width="480" height="480">
                        <figcaption class="absolute inset-x-0 bottom-0 bg-charbon/80 px-3 py-2 text-sm font-semibold text-blanc md:translate-y-full md:transition-transform md:duration-300 md:group-hover:translate-y-0">{{ $dish->name }}@if($dish->image_credit)<span class="block font-normal">Photo {{ $dish->image_credit }}</span>@endif</figcaption>
                    </figure>
                @endforeach
            @endforeach
        </div>
    </section>
@endif

@if($restaurant->accepts_reservations)
    <section id="reserver" class="voile scroll-mt-16 text-blanc">
        @if($last = $featured->last())<img src="{{ $last->imageUrl() }}" alt="" loading="lazy">@endif
        <div class="cadre grid gap-10 py-section md:grid-cols-2">
            <div>
                <h2 class="titre-section">Réserver une table</h2>
                <p class="mt-6 max-w-md text-lg">Laissez votre numéro : le restaurant vous rappelle pour confirmer.</p>
            </div>
            <form method="POST" action="{{ route('public.reservation', $restaurant->slug) }}" class="grid gap-4 bg-blanc p-5 text-charbon sm:grid-cols-2 md:p-7">
                @csrf
                @if(session('success'))<p class="border-l-4 border-feuille bg-brume p-3 font-semibold sm:col-span-2" role="status">{{ session('success') }}</p>@endif
                <x-field name="name" label="Votre nom" autocomplete="name" required/>
                <x-field name="phone" label="Téléphone" type="tel" autocomplete="tel" inputmode="tel" required/>
                <x-field name="reserved_at" label="Date et heure" type="datetime-local" min="{{ now()->addHour()->format('Y-m-d\TH:00') }}" required/>
                <x-field name="guests" label="Nombre de personnes" type="number" min="1" max="60" inputmode="numeric" required/>
                <x-field name="note" label="Remarque (facultatif)" class="sm:col-span-2"/>
                <button class="btn-principal sm:col-span-2">Demander la réservation</button>
            </form>
        </div>
    </section>
@endif
@endsection

@section('footer')
    <div>
        <h2 class="text-xl">{{ $restaurant->name }}</h2>
        <address class="mt-3 space-y-1 not-italic text-trait">
            <p>{{ $restaurant->address }}</p><p>{{ $restaurant->city }}</p>
            @if($tel)<p><a class="underline underline-offset-4" href="tel:{{ $tel }}">{{ $restaurant->phone }}</a></p>@endif
        </address>
    </div>
    <div>
        <h2 class="text-xl">Horaires</h2>
        <p class="mt-3 text-trait">{{ $restaurant->opening_hours ?: 'Appelez le restaurant' }}</p>
    </div>
@endsection
