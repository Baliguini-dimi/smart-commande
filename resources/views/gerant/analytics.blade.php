@extends('layouts.panel')
@section('title', 'Statistiques')
@section('actions')
    @foreach($periods as $days => $label)<a class="filtre inline-flex items-center" href="{{ route('gerant.analytics', ['jours' => $days]) }}" @if($report['days'] === $days) aria-current="true" @endif>{{ $label }}</a>@endforeach
@endsection

@section('content')
@php $now = $report['current']; $before = $report['previous']; $than = 'par rapport aux '.$report['days'].' jours d\'avant'; @endphp
<dl class="grid grid-cols-2 border-l border-t border-trait lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
    <div class="col-span-2 border-b border-r border-trait p-4 lg:col-span-1"><dt>Ventes encaissées</dt><dd><span class="font-titre text-4xl font-bold text-bissap"><x-money :amount="$now['sales']"/></span><x-change :current="$now['sales']" :previous="$before['sales']" :than="$than"/></dd></div>
    <div class="border-b border-r border-trait p-4"><dt>Commandes payées</dt><dd><span class="font-titre text-3xl font-bold">{{ number_format($now['orders'], 0, ',', "\u{00A0}") }}</span><x-change :current="$now['orders']" :previous="$before['orders']" than=""/></dd></div>
    <div class="border-b border-r border-trait p-4"><dt>Panier moyen</dt><dd><span class="font-titre text-3xl font-bold"><x-money :amount="$now['basket']"/></span><x-change :current="$now['basket']" :previous="$before['basket']" than=""/></dd></div>
    <div class="col-span-2 border-b border-r border-trait p-4 lg:col-span-1"><dt>Temps de préparation</dt><dd><span class="font-titre text-3xl font-bold">{{ $report['preparation'] === null ? 'Non mesuré' : $report['preparation'].' min' }}</span><p class="mt-1 text-sm text-cendre">{{ $report['cancelled'] }} {{ $report['cancelled'] > 1 ? 'commandes annulées' : 'commande annulée' }}</p></dd></div>
</dl>

@if(! $now['orders'])
    <x-empty icon="stats" class="mt-8">Aucune vente encaissée sur cette période. Choisissez une période plus longue.</x-empty>
@else
<section class="mt-10"><h2 class="text-2xl">Ventes encaissées</h2><x-chart.columns :points="$report['sales']" label="Ventes encaissées" money/></section>
<div class="mt-10 grid gap-x-14 gap-y-10 lg:grid-cols-2">
    <section><h2 class="text-2xl">Heures de commande</h2>@if($report['hours']->isNotEmpty())<x-chart.columns :points="$report['hours']" label="Commandes par heure"/>@endif</section>
    <section><h2 class="text-2xl">Plats les plus vendus</h2><x-chart.bars :points="$report['dishes']" class="mt-4"/></section>
    <section><h2 class="text-2xl">Moyens de paiement</h2><x-chart.bars :points="$report['methods']" money class="mt-4"/></section>
    <section><h2 class="text-2xl">Type de commande</h2><x-chart.bars :points="$report['types']" money class="mt-4"/></section>
    @if($report['team']->isNotEmpty())<section><h2 class="text-2xl">Commandes prises par l'équipe</h2><x-chart.bars :points="$report['team']" class="mt-4"/></section>@endif
</div>
@endif
@endsection
