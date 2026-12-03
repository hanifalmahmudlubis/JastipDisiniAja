@props(['amount' => 0])
<span {{ $attributes->merge(['class' => 'font-bold tabular-nums']) }}>{{ \App\Support\Format::rupiah((int) $amount) }}</span>
