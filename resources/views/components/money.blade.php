@props(['cents'])
<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>R$ {{ number_format(((int) $cents) / 100, 2, ',', '.') }}</span>
