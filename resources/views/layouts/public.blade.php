@extends('layouts.base', ['scripts' => ['resources/js/public.js']])

@section('body')
<header data-entete class="entete fixed inset-x-0 top-0 z-40 text-blanc">
    <div class="cadre flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" aria-label="Au Grin, accueil">
            <img src="/brand/logo-light.svg" alt="" width="149" height="80" class="entete-logo">
        </a>
        <nav class="hidden items-center gap-7 font-semibold md:flex" aria-label="Navigation principale">
            @yield('nav')
        </nav>
        <details class="group relative md:hidden">
            <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center [&::-webkit-details-marker]:hidden" aria-label="Menu">
                <x-icon name="liste" class="h-7 w-7 group-open:hidden"/><x-icon name="croix" class="hidden h-7 w-7 group-open:block"/>
            </summary>
            <nav class="absolute right-0 top-full flex w-64 flex-col gap-1 bg-charbon p-4 text-lg font-semibold" aria-label="Navigation mobile">
                @yield('nav')
            </nav>
        </details>
    </div>
</header>

<main id="contenu">@yield('content')</main>

<footer class="bg-charbon text-blanc">
    <div class="cadre grid gap-10 py-14 md:grid-cols-[1.4fr_1fr_1fr]">
        <div>
            <img src="/brand/logo-light.svg" alt="Au Grin" width="186" height="100" loading="lazy">
            <p class="mt-4 max-w-sm text-trait">La commande à table, à emporter et en livraison pour les restaurants et maquis de Côte d'Ivoire.</p>
        </div>
        @hasSection('footer')
            @yield('footer')
        @else
            <div>
                <h2 class="text-xl">Restaurateurs</h2>
                <ul class="mt-3 space-y-1">
                    <li><a class="inline-block py-1.5 underline-offset-4 hover:underline" href="{{ route('register') }}">Ouvrir un compte</a></li>
                    <li><a class="inline-block py-1.5 underline-offset-4 hover:underline" href="{{ route('login') }}">Se connecter</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-xl">Paiements acceptés</h2>
                <p class="mt-3 text-trait">Wave, Orange Money, MTN MoMo, Moov Money et espèces.</p>
            </div>
        @endif
    </div>
    @if(config('app.demo'))<p class="cadre border-t border-cendre py-5 text-trait">Démonstration : restaurants, ventes et personnes fictifs. <a class="font-semibold text-banane underline underline-offset-4" href="{{ route('login') }}">Essayer les écrans de l'équipe</a></p>@endif
</footer>
@endsection
