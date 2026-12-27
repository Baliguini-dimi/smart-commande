@extends('layouts.base')
@section('title', 'Commande '.$order->id)

@section('body')
<x-data :value="[
    'status' => $order->status,
    'payment' => $order->payment_status,
    'statusUrl' => route('client.order.status', $order),
    'payUrl' => route('client.payment.initiate', $order),
]"/>
<div x-data="track">
    <header class="bg-bissap text-blanc">
        <div class="mx-auto max-w-xl px-4 py-6">
            <img src="/brand/logo-light.svg" alt="Au Grin" width="112" height="60">
            <h1 class="mt-5 text-4xl">Commande {{ $order->id }}</h1>
            <p class="mt-1 text-lg">{{ $order->restaurant->name }}, {{ mb_strtolower(mb_substr($order->destination(), 0, 1)).mb_substr($order->destination(), 1) }}</p>
        </div>
    </header>
    <main id="contenu" class="mx-auto max-w-xl px-4 py-8">
        <p x-cloak x-show="offline" class="mb-5 border-l-4 border-banane bg-brume p-3">Connexion perdue. La page se remettra à jour toute seule.</p>

        <div x-cloak x-show="status === 'cancelled'" class="border-l-4 border-piment bg-brume p-4">
            <h2 class="text-2xl">Commande annulée</h2><p class="mt-1">Adressez-vous au personnel du restaurant.</p>
        </div>

        <ol x-show="status !== 'cancelled'" aria-live="polite">
            @foreach(['pending' => ['Reçue', 'Le restaurant a votre commande.'], 'preparing' => ['En cuisine', 'Vos plats sont en préparation.'], 'ready' => ['Prête', match($order->type) { 'takeaway' => 'Vous pouvez venir la chercher.', 'delivery' => 'Elle part en livraison.', default => 'Elle arrive à votre table.' }], 'served' => [$order->type === 'dine_in' ? 'Servie' : 'Remise', 'Bon appétit.']] as $step => [$title, $text])
                <li class="relative flex gap-4 pb-7 last:pb-0">
                    @unless($loop->last)<span class="absolute left-[1.1rem] top-9 h-full w-1" :class="reached('{{ ['pending' => 'preparing', 'preparing' => 'ready', 'ready' => 'served'][$step] }}') ? 'bg-bissap' : 'bg-trait'"></span>@endunless
                    <span class="z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2" :class="reached('{{ $step }}') ? 'border-bissap bg-bissap text-blanc' : 'border-trait bg-blanc text-cendre'"><span x-show="reached('{{ $step }}')"><x-icon name="check" class="h-5 w-5"/></span></span>
                    <span :class="reached('{{ $step }}') || 'text-cendre'"><strong class="block font-titre text-2xl">{{ $title }}</strong><span x-show="status === '{{ $step }}'">{{ $text }}</span></span>
                </li>
            @endforeach
        </ol>

        <section class="mt-8 border-t-2 border-charbon pt-5">
            <h2 class="text-2xl">Détail</h2>
            <ul class="mt-2 divide-y divide-trait">
                @foreach($order->orderItems as $item)
                    <li class="flex justify-between gap-4 py-2.5"><span><strong>{{ $item->quantity }} x</strong> {{ $item->dish_name }}@if($item->options)<span class="block text-sm text-cendre">{{ implode(', ', array_column($item->options, 'name')) }}</span>@endif</span><x-money :amount="$item->subtotal"/></li>
                @endforeach
                @if($order->delivery_fee)<li class="flex justify-between py-2.5"><span>Livraison</span><x-money :amount="$order->delivery_fee"/></li>@endif
            </ul>
            <p class="flex items-baseline justify-between border-t-2 border-charbon pt-3 font-semibold">Total <x-money :amount="$order->total_amount" class="font-titre text-3xl font-bold text-bissap"/></p>
        </section>

        <section class="mt-6">
            <p x-cloak x-show="payment === 'paid'" class="flex items-center gap-2 font-semibold text-feuille"><x-icon name="check"/>Commande payée</p>
            <p x-cloak x-show="payment === 'refunded'" class="font-semibold">Commande remboursée</p>
            <div x-show="payment !== 'paid' && payment !== 'refunded' && status !== 'cancelled'">
                @if($order->payment_method !== 'cash' && $mobilePayment)
                    <button type="button" class="btn-principal w-full text-lg" @click="pay()" :disabled="paying">Payer <x-money :amount="$order->total_amount"/> par {{ App\Enums\PaymentMethod::from($order->payment_method)->label() }}</button>
                    <p class="mt-2 text-sm text-cendre">Paiement sur la page sécurisée de Paystack. Vous pouvez aussi régler {{ $order->type === 'delivery' ? 'au livreur' : 'à la caisse' }}.</p>
                @else
                    <p class="bg-brume p-4">{{ $order->type === 'delivery' ? 'Vous réglez au livreur' : 'Vous réglez à la caisse' }}, {{ $order->payment_method === 'cash' ? 'en espèces' : 'par '.App\Enums\PaymentMethod::from($order->payment_method)->label() }}.</p>
                @endif
                <p class="erreur" x-show="error" x-text="error" role="alert"></p>
            </div>
        </section>
        <a class="btn-trait mt-8 w-full" href="{{ $order->restaurantTable ? route('client.menu', [$order->restaurant->slug, $order->restaurantTable->number, $order->restaurantTable->access_code]) : route('public.restaurant', $order->restaurant->slug) }}">{{ $order->restaurantTable ? 'Commander autre chose' : 'Retour au restaurant' }}</a>
    </main>
</div>
@endsection
