@props(['type', 'id', 'label' => 'Laporkan', 'subject' => null])
{{-- Membuka modal laporan bersama (<x-report-modal>, dipasang sekali di layout). --}}
@if (auth()->check() && ! auth()->user()->isAdmin())
    <button type="button"
        x-data x-on:click="$dispatch('open-report', { type: @js($type), id: @js((int) $id), subject: @js($subject) })"
        {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-ink-600 transition hover:bg-bloom-50 hover:text-bloom-700']) }}>
        <x-icon name="flag" class="size-4" /> {{ $label }}
    </button>
@endif
