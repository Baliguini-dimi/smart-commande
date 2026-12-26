@props(['points', 'label', 'money' => false])
@php
    $max = max(1, $points->max('value'));
    $peak = $points->search(fn ($point) => $point['value'] === $points->max('value'));
    $step = max(1, (int) ceil($points->count() / 8));
    $format = fn ($value) => number_format($value, 0, ',', "\u{202F}").($money ? ' F' : '');
@endphp
<figure {{ $attributes }}>
    <div class="relative flex h-52 items-end gap-0.5 border-b-2 border-charbon pt-8" role="img" aria-label="{{ $label }}. Maximum : {{ $format($max) }}, {{ $points[$peak]['title'] ?? $points[$peak]['label'] }}.">
        @foreach($points as $point)
            <div class="group relative flex h-full flex-1 items-end justify-center" tabindex="-1">
                <span class="block w-full max-w-[2.5rem] rounded-t bg-bissap transition-colors group-hover:bg-charbon" style="height: {{ $point['value'] ? max(1, round($point['value'] * 100 / $max, 1)) : 0 }}%"></span>
                @if($loop->index === $peak)<span class="absolute inset-x-0 -top-7 flex {{ $loop->index > $loop->count * .8 ? 'justify-end' : ($loop->index < $loop->count * .2 ? 'justify-start' : 'justify-center') }} group-hover:invisible"><span class="whitespace-nowrap text-sm font-semibold">{{ $format($point['value']) }}</span></span>@endif
                <span class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap bg-charbon px-2 py-1 text-sm text-blanc group-hover:block {{ $loop->index > $loop->count / 2 ? 'right-0' : 'left-0' }}">{{ $point['title'] ?? $point['label'] }} : <strong>{{ $format($point['value']) }}</strong></span>
            </div>
        @endforeach
    </div>
    <div class="flex gap-0.5 pt-1 text-sm text-cendre" aria-hidden="true">
        @foreach($points as $point)<span class="relative h-5 flex-1"><span class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap">{{ $loop->index % $step === 0 ? $point['label'] : '' }}</span></span>@endforeach
    </div>
    <details class="mt-2 text-sm">
        <summary class="inline-block cursor-pointer py-2 font-semibold text-bissap">Voir les chiffres</summary>
        <table class="tableau mt-1"><tbody>
            @foreach($points as $point)<tr><td>{{ $point['title'] ?? $point['label'] }}</td><td class="text-right font-semibold">{{ $format($point['value']) }}</td></tr>@endforeach
        </tbody></table>
    </details>
</figure>
