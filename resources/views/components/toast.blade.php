{{--
    Toast global (DESIGN.md §3): membaca flash session `status`/`success`/`error`/`info`,
    dan event browser `toast` ({ type, message }) dari Livewire/JS. Hilang setelah 4 detik.
--}}
@php
    $initial = collect([
        ['type' => 'success', 'message' => session('success') ?? (is_string(session('status')) && ! in_array(session('status'), ['verification-link-sent', 'profile-updated', 'password-updated'], true) ? session('status') : null)],
        ['type' => 'error', 'message' => session('error')],
        ['type' => 'info', 'message' => session('info')],
    ])->filter(fn ($t) => filled($t['message']))->values();
@endphp
<div x-data="{
        toasts: [],
        push(t) { const id = Date.now() + Math.random(); this.toasts.push({ id, ...t }); setTimeout(() => this.remove(id), 4000); },
        remove(id) { this.toasts = this.toasts.filter(t => t.id !== id); },
    }"
    x-init="@js($initial).forEach(t => push(t))"
    x-on:toast.window="push($event.detail)"
    aria-live="polite" role="status"
    class="pointer-events-none fixed inset-x-0 top-16 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6">
    <template x-for="t in toasts" :key="t.id">
        <div class="pointer-events-auto relative flex w-full max-w-sm items-start gap-3 overflow-hidden rounded-xl bg-white p-4 pl-5 text-sm ring-1"
            :class="{ 'ring-ocean-700/30 text-ocean-700': t.type === 'success', 'ring-bloom-700/30 text-bloom-700': t.type === 'error', 'ring-ocean-700/30 text-ocean-700': t.type === 'info', }">
            <span class="absolute inset-y-0 left-0 w-1.5"
                :class="{ 'bg-ocean-600': t.type === 'success', 'bg-bloom-600': t.type === 'error', 'bg-ocean-600': t.type === 'info' }"></span>
            <span class="flex-1 font-medium text-ink-900" x-text="t.message"></span>
            <button type="button" x-on:click="remove(t.id)" class="text-ink-600 hover:text-ink-900">
                <x-icon name="x-mark" class="size-5" label="Tutup" />
            </button>
        </div>
    </template>
</div>
