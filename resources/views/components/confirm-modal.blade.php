@props(['name', 'title', 'danger' => false, 'confirmLabel' => 'Ya, lanjutkan', 'action' => null, 'method' => 'POST', 'reasonLabel' => null])
{{--
    Modal konfirmasi untuk aksi yang tidak bisa dibatalkan (DESIGN.md §3, §5.8).
    Buka dengan: x-on:click="$dispatch('open-modal', '{{ $name }}')".
    Fokus terjebak di dalam modal, tertutup dengan Esc (DESIGN.md §7).
--}}
<div x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === @js($name)) { open = true; $nextTick(() => $refs.panel.querySelector('textarea, input:not([type=hidden]), button')?.focus()) }"
    x-on:keydown.escape.window="open = false"
    x-show="open" x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
    role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title">
    <div class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm" x-on:click="open = false"
        x-show="open" x-transition.opacity.duration.200ms></div>
    <div x-ref="panel" x-trap.noscroll="open"
        x-show="open"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 sm:scale-95"
        class="relative w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
        <h2 id="{{ $name }}-title" class="text-lg font-semibold text-stone-900">{{ $title }}</h2>
        <div class="mt-2 text-sm text-stone-600">{{ $slot }}</div>

        <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
            @csrf
            @if (strtoupper($method) !== 'POST')
                @method($method)
            @endif
            @if ($reasonLabel)
                <x-textarea name="reason" :label="$reasonLabel" rows="3" required id="{{ $name }}-reason" />
            @endif
            {{ $fields ?? '' }}
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button type="button" variant="ghost" x-on:click="open = false">Batal</x-button>
                <x-button :variant="$danger ? 'danger' : 'primary'">{{ $confirmLabel }}</x-button>
            </div>
        </form>
    </div>
</div>
