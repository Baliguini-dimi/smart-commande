@extends('layouts.public')
@section('title', 'Commander au restaurant et au maquis')
@section('description', "Au Grin permet de commander à table, à emporter ou en livraison dans les restaurants et maquis de Côte d'Ivoire, et de payer à la caisse ou au livreur, par Mobile Money ou en espèces.")

@section('nav')
    <a class="py-2 hover:text-banane" href="#restaurants">Restaurants</a>
    <a class="py-2 hover:text-banane" href="#fonctionnement">À table</a>
    <a class="py-2 hover:text-banane" href="#restaurateurs">Restaurateurs</a>
    <a class="btn-banane" href="{{ route('login') }}">Se connecter</a>
@endsection

@section('content')
<section class="voile flex min-h-[88svh] items-end text-blanc md:min-h-screen">
    @if($cover)
        <img src="{{ $cover->coverUrl() }}" srcset="{{ $cover->smallCoverUrl() }} 480w, {{ $cover->coverUrl() }} 1200w" sizes="100vw" alt="" fetchpriority="high">
    @endif
    <div class="cadre pb-14 pt-36 md:pb-24">
        <h1 class="max-w-3xl text-5xl md:text-7xl">Commandez à table sans attendre le serveur</h1>
        <p class="mt-5 max-w-xl text-lg md:text-xl">Scannez le code posé sur la table, choisissez vos plats, réglez&nbsp;à&nbsp;la&nbsp;caisse.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a class="btn-banane" href="#restaurants">Voir les restaurants <x-icon name="fleche" class="h-5 w-5"/></a>
            <a class="btn border-2 border-blanc hover:bg-blanc hover:text-charbon" href="#restaurateurs">J'ai un restaurant</a>
        </div>
    </div>
</section>

<section id="restaurants" class="scroll-mt-16 py-section">
    <div class="cadre">
        <h2 class="titre-section">Où manger</h2>
        <div class="mt-10 divide-y-2 divide-charbon border-y-2 border-charbon">
            @forelse($restaurants as $restaurant)
                <a href="{{ route('public.restaurant', $restaurant->slug) }}" class="group grid gap-4 py-6 md:grid-cols-[16rem_1fr_auto] md:items-center md:gap-8" data-entree="fondu">
                    <span class="photo block aspect-[4/3] md:aspect-[3/2]">
                        @if($restaurant->cover)
                            <img src="{{ $restaurant->smallCoverUrl() }}" alt="" loading="lazy" width="480" height="320">
                        @else
                            <span class="flex h-full items-center justify-center text-cendre"><x-icon name="marmite" class="h-14 w-14"/></span>
                        @endif
                    </span>
                    <span>
                        <span class="block font-titre text-3xl font-bold group-hover:text-bissap">{{ $restaurant->name }}</span>
                        <span class="mt-1 flex items-center gap-2 text-cendre"><x-icon name="lieu" class="h-5 w-5"/>{{ implode(', ', array_filter([$restaurant->address, $restaurant->city])) ?: 'Adresse à venir' }}</span>
                        <span class="mt-2 block max-w-xl">{{ Str::limit($restaurant->description, 130) }}</span>
                    </span>
                    <span class="flex flex-wrap items-center gap-x-4 gap-y-1 font-semibold md:flex-col md:items-end">
                        <span>Sur place</span>
                        @if($restaurant->accepts_takeaway)<span>À emporter</span>@endif
                        @if($restaurant->accepts_delivery)<span>Livraison</span>@endif
                    </span>
                </a>
            @empty
                <p class="py-10 text-lg">Les premiers restaurants arrivent bientôt.</p>
            @endforelse
        </div>
    </div>
</section>

<section id="fonctionnement" class="scroll-mt-16 bg-bissap text-blanc">
    <div class="cadre grid gap-10 py-section md:grid-cols-[1fr_1.3fr] md:gap-20">
        <h2 class="titre-section self-start" data-entree="gauche">Du code QR à l'assiette</h2>
        <ol class="space-y-8 text-lg" data-entree="droite">
            <li class="border-l-4 border-banane pl-5"><strong class="block font-titre text-2xl">Vous scannez</strong>Le code de la table ouvre la carte du jour. Il n'y a rien à installer et pas de compte à créer.</li>
            <li class="border-l-4 border-banane pl-5"><strong class="block font-titre text-2xl">Vous choisissez</strong>Piment, accompagnement, remarque pour la cuisine : chacun commande ce qu'il veut depuis son téléphone.</li>
            <li class="border-l-4 border-banane pl-5"><strong class="block font-titre text-2xl">Vous suivez</strong>La page indique quand la cuisine commence et quand le plat est prêt. Vous réglez à la caisse ou au livreur, par Mobile Money ou en espèces.</li>
        </ol>
    </div>
</section>

<section id="restaurateurs" class="scroll-mt-16 py-section">
    <div class="cadre">
        <div class="grid gap-8 md:grid-cols-2 md:gap-16">
            <div>
                <h2 class="titre-section">Pour votre restaurant</h2>
                <p class="mt-6 text-lg">La cuisine voit les commandes arriver, le caissier clôture sa caisse au franc près et vous suivez les ventes du jour, même quand vous n'êtes pas sur place.</p>
            </div>
            <ul class="space-y-3 text-lg md:pt-3">
                @foreach(['Un compte par employé, avec seulement les droits utiles', 'Une clôture de caisse qui montre les écarts', 'Les ruptures signalées depuis la cuisine', 'Un affichage léger, pensé pour les petites connexions'] as $point)
                    <li class="flex gap-3"><x-icon name="check" class="mt-0.5 text-bissap"/>{{ $point }}</li>
                @endforeach
            </ul>
        </div>

        @if($plans->isNotEmpty())
            <div class="mt-12 border-t-2 border-charbon">
                @foreach($plans as $plan)
                    <div class="grid gap-2 border-b border-trait py-5 md:grid-cols-[1fr_2fr_auto] md:items-center">
                        <h3 class="text-2xl">{{ $plan->name }}</h3>
                        <p class="text-cendre">{{ $plan->max_tables }} tables, {{ $plan->max_menus }} {{ $plan->max_menus > 1 ? 'menus actifs' : 'menu actif' }}</p>
                        <p class="font-titre text-2xl font-bold text-bissap"><x-money :amount="$plan->priceFor(1)"/> <span class="font-texte text-base font-normal text-cendre">par mois, ou <x-money :amount="$plan->priceFor(12)"/> par an</span></p>
                    </div>
                @endforeach
            </div>
            <p class="mt-8 text-lg"><strong>{{ App\Services\SubscriptionService::TRIAL_DAYS }} jours d'essai gratuit</strong>, sans carte ni paiement.</p>
        @endif
        <a class="btn-principal mt-4" href="{{ route('register') }}">Ouvrir un compte restaurant</a>
    </div>
</section>
@endsection
