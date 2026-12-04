<x-app-layout title="Chat">
    <div class="lg:grid lg:grid-cols-[20rem_1fr] lg:gap-6">
        {{-- Daftar percakapan: tampil penuh di mobile bila belum memilih, kolom kiri di desktop --}}
        <aside class="{{ $active ? 'hidden lg:block' : '' }}">
            <div class="mb-3 flex items-center justify-between">
                <h1 class="text-xl font-bold">Chat</h1>
                <x-button type="button" size="sm" variant="secondary" x-data x-on:click="$dispatch('open-modal', 'hubungi-admin')">Hubungi Admin</x-button>
            </div>
            @if ($conversations->isEmpty())
                <x-empty-state icon="chat" title="Belum ada percakapan" description="Tanya penjual langsung dari halaman trip atau pesananmu." />
            @else
                <ul class="space-y-2 stagger">
                    @foreach ($conversations as $conversation)
                        @php
                            $other = $conversation->users->firstWhere('id', '!=', auth()->id());
                            $name = $conversation->type === \App\Enums\ConversationType::Support
                                ? ($conversation->subject ?? 'Bantuan admin')
                                : ($other?->sellerProfile?->shop_name ?? $other?->name ?? 'Percakapan');
                            $last = $conversation->messages->first();
                        @endphp
                        <li>
                            <a href="{{ route('chat.show', $conversation) }}"
                                class="flex items-center gap-3 rounded-2xl p-3 transition hover:-translate-y-0.5 {{ $active?->is($conversation) ? 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white shadow-md' : 'bg-white ring-1 ring-stone-200 hover:shadow-md' }}">
                                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-gradient-to-br {{ \App\Support\Palette::gradient($name) }} font-bold text-white ring-2 ring-white/40">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="truncate font-semibold">{{ $name }}</span>
                                        @if ($conversation->type !== \App\Enums\ConversationType::BuyerSeller)
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $conversation->type === \App\Enums\ConversationType::Dispute ? 'bg-red-100 text-red-800' : 'bg-violet-100 text-violet-800' }}">{{ $conversation->type->label() }}</span>
                                        @endif
                                    </span>
                                    <span class="block truncate text-sm {{ $active?->is($conversation) ? 'text-white/85' : 'text-stone-600' }}">{{ $last?->body ?? ($last?->attachment_path ? 'Gambar' : 'Belum ada pesan') }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </aside>

        <section class="{{ $active ? '' : 'hidden lg:block' }}">
            @if ($active)
                <livewire:chat-room :conversation="$active" :key="'room-'.$active->id" />
            @else
                <x-empty-state icon="chat" title="Pilih percakapan" description="Pesan baru muncul langsung tanpa perlu memuat ulang halaman." />
            @endif
        </section>
    </div>

    <x-confirm-modal name="hubungi-admin" title="Hubungi Admin" confirm-label="Mulai percakapan" :action="route('chat.support')">
        Ceritakan singkat masalahmu, admin akan membalas di chat.
        <x-slot:fields>
            <x-input name="subject" id="support-subject" label="Topik" required maxlength="120" placeholder="Mis. bukti bayar tidak bisa diunggah" />
        </x-slot:fields>
    </x-confirm-modal>
</x-app-layout>
