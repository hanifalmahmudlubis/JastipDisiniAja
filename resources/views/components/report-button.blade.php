@props(['type', 'id', 'label' => 'Laporkan', 'subject' => null])
{{-- Membuka modal laporan bersama (<x-report-modal>, dipasang sekali di layout). --}}
@auth
    <button type="button"
        x-data x-on:click="$dispatch('open-report', { type: @js($type), id: @js((int) $id), subject: @js($subject) })"
        {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-stone-600 transition hover:bg-red-50 hover:text-red-700']) }}>
        <x-icon name="flag" class="size-4" /> {{ $label }}
    </button>
@endauth
