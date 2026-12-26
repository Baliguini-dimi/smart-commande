@extends('layouts.panel')
@section('title', 'Commandes')
@section('actions')
    @can('orders.take')<a class="btn-principal" href="{{ route('gerant.orders.create') }}"><x-icon name="plus" class="h-5 w-5"/>Nouvelle commande</a>@endcan
@endsection

@section('content')
<form method="GET" class="mb-4 flex max-w-md gap-2">
    <label class="sr-only" for="q">Numéro, table ou téléphone</label>
    <input id="q" name="q" type="search" class="champ" value="{{ $search }}" placeholder="Numéro, table ou téléphone">
    <button class="btn-trait" aria-label="Chercher"><x-icon name="recherche" class="h-5 w-5"/></button>
</form>
<nav class="mb-6 flex gap-2 overflow-x-auto pb-1" aria-label="Filtrer les commandes">
    @foreach($filters as $value => $label)<a class="filtre inline-flex items-center" href="{{ route('gerant.orders.index', ['etat' => $value]) }}" @if($search === '' && $filter === $value) aria-current="true" @endif>{{ $label }}</a>@endforeach
</nav>

<div id="commandes" x-data="live(12)" data-dernier="{{ $orders->max('id') ?? 0 }}">
    @foreach($callingTables as $table)
        <div class="mb-3 flex items-center justify-between gap-3 bg-banane p-3 font-semibold">
            <span class="flex items-center gap-2"><x-icon name="cloche"/>Table {{ $table->number }} appelle, il y a {{ (int) $table->waiter_called_at->diffInMinutes() }} min</span>
            @can('calls.answer')<x-action :to="route('gerant.tables.answerCall', $table)">J'y vais</x-action>@endcan
        </div>
    @endforeach

    @forelse($orders as $order)
        @php $next = collect($order->isCancelled() ? [] : auth()->user()->role->allowedStatuses())->first(fn ($status) => App\Enums\OrderStatus::from($order->status)->canBecome($status)); @endphp
        <article class="mb-4 border-2 {{ $order->status === 'pending' ? 'border-banane' : 'border-trait' }}">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-trait px-4 py-3">
                <h2 class="text-xl">{{ $order->destination() }} <span class="font-texte text-base font-normal text-cendre">#{{ $order->id }}</span></h2>
                <span class="etat etat-{{ $order->status }}">{{ $order->statusLabel() }}</span>
            </header>
            <div class="grid gap-4 px-4 py-3 md:grid-cols-[1fr_auto]">
                <div>
                    <ul>@foreach($order->orderItems as $item)<li><strong>{{ $item->quantity }} x {{ $item->dish_name }}</strong>@if($item->options || $item->note)<span class="text-cendre"> {{ implode(', ', array_filter([...array_column($item->options ?? [], 'name'), $item->note])) }}</span>@endif</li>@endforeach</ul>
                    @if($order->client_note)<p class="mt-2 border-l-4 border-banane pl-2">{{ $order->client_note }}</p>@endif
                    @if($order->customer_name || $order->customer_phone)<p class="mt-2">{{ $order->customer_name }} @if($order->customer_phone)<a class="font-semibold text-bissap underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}">{{ $order->customer_phone }}</a>@endif</p>@endif
                    @if($order->delivery_address)<p>{{ $order->delivery_address }}</p>@endif
                    @if($order->cancel_reason)<p class="mt-2 text-piment">Annulée : {{ $order->cancel_reason }}</p>@endif
                    <p class="mt-2 text-sm text-cendre">{{ $order->created_at->isToday() ? $order->created_at->format('H:i') : $order->created_at->format('d/m/Y H:i') }}{{ $order->taker ? ', prise par '.$order->taker->name : '' }}</p>
                </div>
                @can('amounts.view')
                <div class="md:text-right">
                    <x-money :amount="$order->total_amount" class="block font-titre text-2xl font-bold"/>
                    <span class="font-semibold {{ $order->isPaid() ? 'text-feuille' : 'text-cendre' }}">{{ match($order->payment_status) { 'paid' => 'Payée, ', 'refunded' => 'Remboursée, ', default => 'À payer, ' } }}{{ App\Enums\PaymentMethod::tryFrom((string) $order->payment_method)?->label() }}</span>
                </div>
                @endcan
            </div>
            @if($next || ($order->payment_status === 'pending' && ! $order->isCancelled()) || $order->isPaid())
            <footer class="flex flex-wrap gap-2 px-4 pb-4">
                @if($next)<x-action :to="route('gerant.orders.updateStatus', $order)" :fields="['status' => $next->value]" class="!bg-bissap !text-blanc !border-bissap">{{ ['preparing' => 'Lancer en cuisine', 'ready' => 'Marquer prête', 'served' => $order->type === 'dine_in' ? 'Marquer servie' : 'Marquer remise'][$next->value] }}</x-action>@endif
                @if($order->payment_status === 'pending' && ! $order->isCancelled())@can('orders.cash')<button type="button" class="btn-trait btn-petit" data-ouvrir="payer-{{ $order->id }}">Encaisser</button>@endcan @endif
                @if(! $order->isCancelled())@can($order->isPaid() ? 'orders.refund' : 'orders.cancel')<button type="button" class="btn-discret btn-petit" data-ouvrir="annuler-{{ $order->id }}">Annuler</button>@endcan @endif
                @if($order->isCancelled() && $order->isPaid())@can('orders.refund')<x-action :to="route('gerant.orders.refund', $order)" confirm="Rembourser cette commande ?">Rembourser</x-action>@endcan @endif
            </footer>
            @endif
        </article>
        @if($order->payment_status === 'pending' && ! $order->isCancelled())@can('orders.cash')@include('gerant.orders.pay')@endcan @endif
        @if(! $order->isCancelled())
            <x-sheet :id="'annuler-'.$order->id" :title="'Annuler la commande #'.$order->id">
                @if($order->isPaid())<p class="mb-3 font-semibold text-piment">Elle est déjà payée : <x-money :amount="$order->total_amount"/> à rendre au client.</p>@endif
                <form method="POST" action="{{ route('gerant.orders.cancel', $order) }}">@csrf @method('PATCH')
                    <label class="etiquette" for="raison-{{ $order->id }}">Raison</label><input id="raison-{{ $order->id }}" name="reason" class="champ" required minlength="3" maxlength="200">
                    <button class="btn mt-4 w-full bg-piment text-blanc">Annuler la commande</button>
                </form>
            </x-sheet>
        @endif
    @empty
        <x-empty icon="liste">{{ $search !== '' ? 'Aucune commande ne correspond à « '.$search.' ».' : 'Rien ici pour le moment. Les nouvelles commandes arrivent toutes seules.' }}</x-empty>
    @endforelse
    @include('gerant.pagination', ['pages' => $orders])
</div>
@endsection
