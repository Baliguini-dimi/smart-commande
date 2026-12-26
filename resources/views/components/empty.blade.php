@props(['icon' => 'marmite'])
<div {{ $attributes->merge(['class' => 'flex items-center gap-4 border-2 border-dashed border-trait p-6 text-cendre']) }}><x-icon :name="$icon" class="h-10 w-10"/><div>{{ $slot }}</div></div>
