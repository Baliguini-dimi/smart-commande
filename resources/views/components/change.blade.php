@props(['current', 'previous', 'than'])
@php $change = App\Services\StatsService::change($current, $previous); @endphp
<p class="mt-1 text-sm text-cendre">
    @if($change === null) Pas de comparaison disponible
    @else <strong class="{{ $change < 0 ? 'text-piment' : 'text-feuille' }}">{{ $change > 0 ? '+' : ($change < 0 ? '−' : '') }}{{ abs($change) }}&nbsp;%</strong> {{ $than }}@endif
</p>
