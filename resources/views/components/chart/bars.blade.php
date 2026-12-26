@props(['points', 'money' => false, 'unit' => ''])
@php $max = max(1, $points->max('value')); @endphp
<ul {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @foreach($points as $point)
        <li>
            <div class="flex justify-between gap-3"><span class="min-w-0 truncate">{{ $point['label'] }}</span>
                <span class="whitespace-nowrap font-semibold">@if($money)<x-money :amount="$point['value']"/>@else{{ number_format($point['value'], 0, ',', "\u{00A0}") }}{{ $unit }}@endif @isset($point['amount'])<span class="ml-2 font-normal text-cendre"><x-money :amount="$point['amount']"/></span>@endisset</span>
            </div>
            <div class="mt-1 h-2 bg-brume"><span class="block h-full rounded-r bg-bissap" style="width: {{ round(max(0, $point['value']) * 100 / $max, 1) }}%"></span></div>
        </li>
    @endforeach
</ul>
