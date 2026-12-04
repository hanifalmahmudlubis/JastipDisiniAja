@php
    $other = $others->first();
    $title = $conversation->type === \App\Enums\ConversationType::Support
        ? ($conversation->subject ?? 'Bantuan admin')
        : ($other?->sellerProfile?->shop_name ?? $other?->name ?? 'Percakapan');
@endphp
<div class="flex h-[calc(100dvh-12rem)] min-h-[28rem] flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200"
    @if ($polling) wire:poll.4s="refreshMessages" @endif
    x-data="{
        realtime: true,
        init() {
            this.$nextTick(() => this.scrollDown());
            // Fallback polling bila Echo/Reverb tidak tersedia (DESIGN.md §5.6).
            const ok = window.Echo && window.Echo.connector && window.Echo.connector.pusher;
            if (!ok) { this.realtime = false; $wire.enablePolling(); return; }
            window.Echo.connector.pusher.connection.bind('state_change', (s) => {
                if (['unavailable', 'failed', 'disconnected'].includes(s.current)) { this.realtime = false; $wire.enablePolling(); }
            });
        },
        scrollDown() { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; },
    }"
    x-on:chat-sent.window="$nextTick(() => scrollDown())">
    <header class="flex items-center gap-3 border-b border-stone-100 bg-gradient-to-r from-teal-50 to-violet-50 px-4 py-3">
        <a href="{{ route('chat.index') }}" class="grid size-9 place-items-center rounded-lg hover:bg-white lg:hidden"><x-icon name="arrow-left" class="size-5" label="Kembali" /></a>
        <span class="grid size-10 place-items-center rounded-full bg-gradient-to-br {{ \App\Support\Palette::gradient($title) }} font-bold text-white">{{ mb_strtoupper(mb_substr($title, 0, 1)) }}</span>
        <div class="min-w-0 flex-1">
            <p class="truncate font-bold">{{ $title }}</p>
            <p class="text-xs text-stone-600">
                {{ $conversation->type->label() }}
                @if ($conversation->order) · {{ $conversation->order->code }} @endif
                <span x-show="!realtime" x-cloak class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">Mode tidak realtime</span>
            </p>
        </div>
        @if ($conversation->hasParticipant(auth()->user()))
            <div class="relative" x-data="{ menu: false }" x-on:click.outside="menu = false">
                <button type="button" x-on:click="menu = !menu" :aria-expanded="menu" class="grid size-9 place-items-center rounded-lg hover:bg-white">
                    <x-icon name="bars-3" class="size-5" label="Menu percakapan" />
                </button>
                <div x-show="menu" x-cloak x-transition.origin.top.right class="absolute right-0 z-10 mt-1 w-48 rounded-xl bg-white p-1 text-sm shadow-xl ring-1 ring-stone-200">
                    <form method="POST" action="{{ route('chat.hide', $conversation) }}">@csrf <button class="block w-full rounded-lg px-3 py-2 text-left hover:bg-stone-100">Sembunyikan dari daftar</button></form>
                    @if ($conversation->type === \App\Enums\ConversationType::BuyerSeller)
                        <form method="POST" action="{{ route('chat.block', $conversation) }}">@csrf <button class="block w-full rounded-lg px-3 py-2 text-left text-red-700 hover:bg-red-50">Blokir pengguna ini</button></form>
                    @endif
                </div>
            </div>
        @endif
    </header>

    <div x-ref="log" role="log" aria-live="polite" aria-label="Isi percakapan" class="flex-1 space-y-3 overflow-y-auto bg-stone-50/60 p-4">
        @if ($hasOlder)
            <div class="text-center"><button type="button" wire:click="loadOlder" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-teal-700 ring-1 ring-stone-200">Muat pesan lama</button></div>
        @endif
        @forelse ($messages as $message)
            <x-chat-bubble :message="$message" :mine="$message->sender_id === auth()->id()" wire:key="msg-{{ $message->id }}" />
        @empty
            <p class="py-10 text-center text-sm text-stone-600">Belum ada pesan. Sapa dulu, mis. "Kak, ukuran L masih ada?"</p>
        @endforelse
    </div>

    @can('send', $conversation)
        <form wire:submit="send" class="flex items-end gap-2 border-t border-stone-100 p-3">
            <label class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-xl text-stone-600 hover:bg-stone-100" title="Lampirkan gambar">
                <x-icon name="plus" class="size-6" label="Lampirkan gambar" />
                <input type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" class="sr-only">
            </label>
            <div class="flex-1">
                @if ($image) <p class="mb-1 text-xs font-semibold text-teal-700">Gambar siap dikirim ✓</p> @endif
                <label for="chat-body" class="sr-only">Tulis pesan</label>
                <textarea id="chat-body" wire:model="body" rows="1" maxlength="2000" placeholder="Tulis pesan…"
                    x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.send() }"
                    class="block max-h-32 w-full resize-none rounded-xl border-stone-200 focus:border-teal-700 focus:ring-teal-700"></textarea>
                @error('body') <p class="text-xs text-red-700">{{ $message }}</p> @enderror
                @error('image') <p class="text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled"
                class="grid size-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-teal-700 to-cyan-700 text-white shadow-md transition hover:-translate-y-0.5 active:scale-90 disabled:opacity-60">
                <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z"/></svg>
                <span class="sr-only">Kirim</span>
            </button>
        </form>
    @else
        <p class="border-t border-stone-100 p-3 text-center text-xs text-stone-600">Kamu melihat percakapan ini sebagai admin (dicatat di audit log).</p>
    @endcan
</div>
