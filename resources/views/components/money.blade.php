@props(['amount'])<span {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>{{ number_format((int) $amount, 0, ',', "\u{202F}") }}&nbsp;F</span>
