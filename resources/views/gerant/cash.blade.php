@extends('layouts.panel')
@section('title', 'Caisse')
@section('content')
@if(! $session)
    <form method="POST" action="{{ route('gerant.cash.open') }}" class="max-w-md border-2 border-charbon p-5">@csrf
        <h2 class="text-2xl">Ouvrir la caisse</h2><p class="mt-1 text-cendre">Comptez les billets et les pièces déjà dans le tiroir.</p>
        <x-field name="opening_float" label="Fond de caisse (FCFA)" type="number" min="0" inputmode="numeric" class="mt-4" required/>
        <button class="btn-principal mt-4 w-full">Ouvrir la caisse</button>
    </form>
@else
    <section class="grid gap-6 bg-bissap p-5 text-blanc md:grid-cols-[1fr_auto] md:items-end">
        <div><p>Espèces attendues dans le tiroir</p><p class="font-titre text-5xl font-bold"><x-money :amount="$session->currentAmount()"/></p><p class="mt-1">Ouverte {{ $session->opened_at->isToday() ? 'à '.$session->opened_at->format('H:i') : 'le '.$session->opened_at->format('d/m à H:i') }}{{ $session->opener ? ' par '.$session->opener->name : '' }}, avec <x-money :amount="$session->opening_float"/></p></div>
        <button type="button" class="btn-banane" data-ouvrir="cloture">Clôturer la caisse</button>
    </section>
    @if($totals->isNotEmpty())
        <dl class="mt-4 flex flex-wrap gap-x-10 gap-y-3">@foreach($totals as $total)<div><dt class="text-cendre">{{ App\Enums\PaymentMethod::tryFrom($total->method)?->label() ?? $total->method }}</dt><dd class="text-xl font-semibold"><x-money :amount="$total->total"/></dd></div>@endforeach</dl>
    @endif
    <x-sheet id="cloture" title="Clôturer la caisse">
        <form method="POST" action="{{ route('gerant.cash.close') }}" class="space-y-4">@csrf
            <x-field name="counted_amount" label="Montant compté dans le tiroir (FCFA)" type="number" min="0" inputmode="numeric" required/>
            <x-field name="note" label="Explication en cas d'écart" maxlength="300"/>
            <button class="btn-principal w-full">Clôturer</button>
        </form>
    </x-sheet>
@endif
<section class="mt-10" id="a-encaisser" x-data="live(15)" data-dernier="{{ $toCollect->max('id') ?? 0 }}">
    <h2 class="text-2xl">À encaisser ({{ $toCollect->count() }})</h2>
    @if($toCollect->isEmpty())<x-empty icon="caisse" class="mt-3">Toutes les commandes sont payées.</x-empty>@else
    <ul class="mt-2 divide-y divide-trait border-y-2 border-charbon">
        @foreach($toCollect as $order)
            <li class="flex items-center justify-between gap-3 py-3"><span><strong>{{ $order->destination() }}</strong> <span class="text-cendre">#{{ $order->id }}</span><span class="block text-sm text-cendre">{{ Str::limit($order->orderItems->map(fn ($item) => $item->quantity.' '.$item->dish_name)->join(', '), 70) }}</span></span>
            <span class="flex flex-wrap items-center justify-end gap-3"><x-money :amount="$order->total_amount" class="text-lg font-semibold"/><button type="button" class="btn-principal btn-petit" data-ouvrir="payer-{{ $order->id }}" @disabled(! $session)>Encaisser</button></span></li>
        @endforeach
    </ul>
    @foreach($toCollect as $order)@include('gerant.orders.pay')@endforeach @endif
</section>
@if($history->isNotEmpty())
<section class="mt-10"><h2 class="text-2xl">Dernières clôtures</h2>
    <ul class="mt-2 divide-y divide-trait">@foreach($history as $past)<li class="flex justify-between gap-3 py-3"><span>{{ $past->closed_at->format('d/m/Y à H:i') }}<span class="block text-sm text-cendre">{{ $past->closer?->name }}{{ $past->note ? ' : '.$past->note : '' }}</span></span><span class="text-right"><x-money :amount="$past->counted_amount" class="font-semibold"/><span class="block text-sm font-semibold {{ $past->difference() === 0 ? 'text-feuille' : 'text-piment' }}">{{ $past->difference() === 0 ? 'Caisse juste' : 'Écart ' }}@if($past->difference() !== 0)<x-money :amount="$past->difference()"/>@endif</span></span></li>@endforeach</ul>
</section>
@endif
@endsection
