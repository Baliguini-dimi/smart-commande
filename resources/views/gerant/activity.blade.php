@extends('layouts.panel')
@section('title', 'Journal')
@section('content')
<p class="mb-4 max-w-2xl text-cendre">Les actions sensibles : annulations, remboursements, caisse, comptes. Personne ne peut modifier ce journal depuis l'application.</p>
@if($logs->isEmpty())<x-empty icon="journal">Rien à signaler pour l'instant.</x-empty>@else
<ul class="divide-y divide-trait border-y-2 border-charbon">@foreach($logs as $log)<li class="grid gap-1 py-3 md:grid-cols-[10rem_12rem_1fr]"><time class="text-cendre">{{ $log->created_at->format('d/m/Y H:i') }}</time><span class="font-semibold">{{ $log->user_name ?? 'Système' }}</span><span>{{ $log->description }}</span></li>@endforeach</ul>
@include('gerant.pagination', ['pages' => $logs])@endif
@endsection
