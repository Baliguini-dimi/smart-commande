<x-sheet :id="'payer-'.$order->id" :title="'Encaisser '.$order->destination()">
    <p class="font-titre text-5xl font-bold text-bissap"><x-money :amount="$order->total_amount"/></p>
    <form method="POST" action="{{ route('gerant.orders.pay', $order) }}" class="mt-5 grid gap-2">@csrf @method('PATCH')
        @foreach(App\Enums\PaymentMethod::cases() as $method)
            <button name="method" value="{{ $method->value }}" class="{{ $method->value === $order->payment_method ? 'btn-principal' : 'btn-trait' }} w-full">Reçu {{ $method === App\Enums\PaymentMethod::Cash ? 'en espèces' : 'par '.$method->label() }}</button>
        @endforeach
    </form>
</x-sheet>
