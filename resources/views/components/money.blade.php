@props(['amount'])<span {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>{{ number_format((int) $amount, 0, ',', "\u{00A0}") }}&nbsp;F</span>
