@extends('layouts.panel')
@section('title', "Aujourd'hui")
@section('actions')
    <a class="btn-principal" href="{{ route('gerant.orders.create') }}"><x-icon name="plus" class="h-5 w-5"/>Nouvelle commande</a>
@endsection

@section('content')
<div id="journee" x-data="live(30)" data-dernier="{{ $openOrders->max('id') ?? 0 }}">
    <section class="grid gap-6 bg-bissap p-5 text-blanc sm:grid-cols-[1.6fr_1fr_1fr] md:p-7" aria-label="Chiffres du jour">
        <div>
            <p>Encaissé depuis ce matin</p>
            <p class="font-titre text-5xl font-bold md:text-6xl"><x-money :amount="$today['sales']"/></p>
            @php $change = App\Services\StatsService::change($today['sales'], $lastWeek['sales']); @endphp
            <p class="mt-1">{{ $change === null ? 'Pas de vente à comparer la semaine dernière' : ($change >= 0 ? '+' : '−').abs($change).' % par rapport à '.now()->locale('fr')->isoFormat('dddd').' dernier, même heure' }}</p>
        </div>
        <div><p>Commandes payées</p><p class="font-titre text-4xl font-bold">{{ $today['orders'] }}</p></div>
        <div><p>Panier moyen</p><p class="font-titre text-4xl font-bold"><x-money :amount="$today['basket']"/></p></div>
    </section>

    <div class="mt-8 grid gap-10 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-10">
            <section>
                <div class="flex items-baseline justify-between"><h2 class="text-2xl">En cours ({{ $openCount }})</h2><a class="py-2 font-semibold text-bissap underline" href="{{ route('gerant.orders.index') }}">Toutes les commandes</a></div>
                @if($openOrders->isEmpty())
                    <x-empty class="mt-3">Aucune commande en cours. Les nouvelles s'affichent ici toutes seules.</x-empty>
                @else
                    <ul class="mt-2 divide-y divide-trait border-y-2 border-charbon">
                        @foreach($openOrders as $order)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <span><strong>#{{ $order->id }}</strong> {{ $order->destination() }}<span class="block text-sm text-cendre">Depuis {{ (int) $order->created_at->diffInMinutes() }} min</span></span>
                                <span class="flex flex-wrap items-center justify-end gap-3"><x-money :amount="$order->total_amount" class="font-semibold"/><span class="etat etat-{{ $order->status }}">{{ $order->statusLabel() }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section>
                <h2 class="text-2xl">Commandes par heure</h2>
                @if($hours->isEmpty())<x-empty icon="horloge" class="mt-3">Le graphique commence à la première commande du jour.</x-empty>@else<x-chart.columns :points="$hours" label="Commandes par heure aujourd'hui"/>@endif
            </section>
        </div>
        <div class="space-y-8">
            <section class="border-l-4 {{ $cash ? 'border-feuille' : 'border-banane' }} pl-4">
                <h2 class="text-2xl">Caisse</h2>
                @if($cash)<p>Ouverte à {{ $cash->opened_at->format('H:i') }}, <strong><x-money :amount="$cash->currentAmount()"/></strong> en espèces.</p>
                @else<p>La caisse est fermée : impossible d'encaisser.</p>@endif
                @if($unpaid->count)<p class="mt-1 font-semibold text-piment">{{ $unpaid->count }} {{ $unpaid->count > 1 ? 'commandes servies non payées' : 'commande servie non payée' }}, <x-money :amount="$unpaid->total"/></p>@endif
                <a class="inline-block py-2 font-semibold text-bissap underline" href="{{ route('gerant.cash') }}">Aller à la caisse</a>
            </section>
            <section>
                <h2 class="text-2xl">Plats les plus demandés</h2>
                @if($topDishes->isEmpty())<p class="mt-2 text-cendre">Rien de vendu pour l'instant.</p>@else<x-chart.bars :points="$topDishes->map(fn ($dish) => Arr::only($dish, ['label', 'value']))" class="mt-3"/>@endif
            </section>
            <section>
                <h2 class="text-2xl">Ruptures</h2>
                <p class="mt-1">{{ $soldOut->isEmpty() ? 'Tous les plats sont disponibles.' : $soldOut->join(', ', ' et ') }}</p>
            </section>
            <section>
                <h2 class="text-2xl">Prochaines réservations</h2>
                @forelse($reservations as $reservation)
                    <p class="flex justify-between border-b border-trait py-2"><span>{{ $reservation->name }}, {{ $reservation->guests }} pers.</span><span class="font-semibold">{{ $reservation->reserved_at->isToday() ? $reservation->reserved_at->format('H:i') : $reservation->reserved_at->format('d/m à H:i') }}</span></p>
                @empty<p class="mt-1 text-cendre">Aucune réservation à venir.</p>@endforelse
            </section>
        </div>
    </div>
</div>
@endsection
