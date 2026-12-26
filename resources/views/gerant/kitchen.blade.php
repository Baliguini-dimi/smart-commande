@extends('layouts.panel')
@section('title', 'Cuisine')
@section('actions')@can('dish.toggle')<button type="button" class="btn-trait" data-ouvrir="ruptures">Signaler une rupture</button>@endcan @endsection
@section('content')
<div id="cuisine" x-data="live(8)" data-dernier="{{ ($columns['pending'] ?? collect())->max('id') ?? 0 }}" class="grid gap-8 md:grid-cols-2">
    @foreach(['pending' => ['À lancer', 'preparing', 'Je commence'], 'preparing' => ['Sur le feu', 'ready', "C'est prêt"]] as $status => [$title, $next, $button])
        <section>
            <h2 class="border-b-4 {{ $status === 'pending' ? 'border-banane' : 'border-bissap' }} pb-2 text-2xl">{{ $title }} ({{ ($columns[$status] ?? collect())->count() }})</h2>
            @forelse($columns[$status] ?? [] as $order)
                @php $minutes = (int) $order->created_at->diffInMinutes(); @endphp
                <article class="mt-4 border-2 {{ $minutes >= 25 ? 'border-piment' : 'border-trait' }} p-4">
                    <header class="flex items-baseline justify-between gap-2"><h3 class="text-2xl">{{ $order->destination() }}</h3><span class="font-semibold {{ $minutes >= 25 ? 'text-piment' : 'text-cendre' }}">{{ $minutes }} min</span></header>
                    <ul class="mt-2 space-y-1.5 text-xl">@foreach($order->orderItems as $item)<li><strong>{{ $item->quantity }} x {{ $item->dish_name }}</strong>@if($item->options || $item->note)<span class="block pl-7 text-lg text-bissap">{{ implode(', ', array_filter([...array_column($item->options ?? [], 'name'), $item->note])) }}</span>@endif</li>@endforeach</ul>
                    @if($order->client_note)<p class="mt-2 border-l-4 border-banane pl-2 text-lg">{{ $order->client_note }}</p>@endif
                    <x-action :to="route('gerant.orders.updateStatus', $order)" :fields="['status' => $next]" class="mt-4 w-full !min-h-[3.25rem] !text-lg {{ $status === 'preparing' ? '!border-feuille !bg-feuille !text-blanc' : '!border-bissap !bg-bissap !text-blanc' }}">{{ $button }}</x-action>
                </article>
            @empty<x-empty class="mt-4">{{ $status === 'pending' ? 'Aucune commande en attente.' : 'Rien sur le feu.' }}</x-empty>@endforelse
        </section>
    @endforeach
</div>
@can('dish.toggle')
<x-sheet id="ruptures" title="Disponibilité des plats">
    <ul class="divide-y divide-trait">@foreach($dishes as $dish)<li class="flex items-center justify-between gap-3 py-2"><span class="{{ $dish->is_available ? '' : 'text-piment line-through' }}">{{ $dish->name }}</span><x-action :to="route('gerant.dishes.toggle', $dish)">{{ $dish->is_available ? 'En rupture' : 'Remettre' }}</x-action></li>@endforeach</ul>
</x-sheet>
@endcan
@endsection
