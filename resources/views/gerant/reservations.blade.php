@extends('layouts.panel')
@section('title', 'Réservations')
@section('content')
@forelse($days as $day => $reservations)
    @php $date = Carbon\Carbon::parse($day)->locale('fr'); @endphp
    <section class="mb-10">
        <h2 class="border-b-2 border-charbon pb-2 text-2xl">{{ $date->isToday() ? "Aujourd'hui" : ($date->isTomorrow() ? 'Demain' : ucfirst($date->isoFormat('dddd D MMMM'))) }} <span class="font-texte text-base font-normal text-cendre">{{ $reservations->whereNotIn('status', ['declined'])->sum('guests') }} personnes</span></h2>
        <ul class="divide-y divide-trait">
            @foreach($reservations as $reservation)
                <li class="grid gap-2 py-4 md:grid-cols-[5rem_1fr_auto] md:items-center">
                    <span class="font-titre text-2xl font-bold">{{ $reservation->reserved_at->format('H:i') }}</span>
                    <div><strong>{{ $reservation->name }}</strong>, {{ $reservation->guests }} {{ $reservation->guests > 1 ? 'personnes' : 'personne' }} <a class="font-semibold text-bissap underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $reservation->phone) }}">{{ $reservation->phone }}</a>@if($reservation->note)<p class="text-cendre">{{ $reservation->note }}</p>@endif</div>
                    <div class="flex flex-wrap items-center gap-2"><span class="font-semibold">{{ $reservation->statusLabel() }}</span>
                        @if($reservation->status === 'pending')
                            <x-action :to="route('gerant.reservations.update', $reservation)" :fields="['status' => 'confirmed']" class="!border-bissap !bg-bissap !text-blanc">Confirmer</x-action>
                            <x-action :to="route('gerant.reservations.update', $reservation)" :fields="['status' => 'declined']" confirm="Refuser cette réservation ?">Refuser</x-action>
                        @elseif($reservation->status === 'confirmed')<x-action :to="route('gerant.reservations.update', $reservation)" :fields="['status' => 'honored']">Client arrivé</x-action>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@empty<x-empty icon="calendrier">Aucune réservation à venir. Elles arrivent depuis la page publique du restaurant.</x-empty>@endforelse
@endsection
