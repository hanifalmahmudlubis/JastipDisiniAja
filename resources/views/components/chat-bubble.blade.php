@props(['message', 'mine' => false])
{{-- Gelembung chat (DESIGN.md §3): saya = kanan gradasi teal, lawan = kiri stone. Isi selalu di-escape. --}}
<div {{ $attributes->merge(['class' => 'flex '.($mine ? 'justify-end' : 'justify-start')]) }}>
    <div class="max-w-[80%] space-y-1 {{ $mine ? 'animate-slide-in-right' : 'animate-slide-in-left' }}">
        @unless ($mine)
            <p class="px-1 text-xs font-semibold text-stone-600">{{ $message->sender?->name }}</p>
        @endunless
        <div class="rounded-2xl px-4 py-2.5 text-sm shadow-sm {{ $mine ? 'rounded-br-md bg-gradient-to-br from-teal-700 to-cyan-700 text-white' : 'rounded-bl-md bg-white text-stone-900 ring-1 ring-stone-200' }}">
            @if ($message->attachment_path)
                <a href="{{ route('files.message-attachment', $message) }}" target="_blank" rel="noopener" class="mb-1 block">
                    <img src="{{ route('files.message-attachment', $message) }}" alt="Lampiran gambar" class="max-h-60 rounded-xl object-cover">
                </a>
            @endif
            @if ($message->ref_type)
                <p class="mb-1 rounded-lg px-2 py-1 text-xs font-semibold {{ $mine ? 'bg-white/15' : 'bg-teal-50 text-teal-700' }}">
                    {{ $message->ref_type === 'order' ? 'Kartu pesanan' : 'Kartu produk' }} #{{ $message->ref_id }}
                </p>
            @endif
            @if ($message->body)
                <p class="whitespace-pre-line break-words">{{ $message->body }}</p>
            @endif
        </div>
        <p class="flex items-center gap-2 px-1 text-[11px] text-stone-500 {{ $mine ? 'justify-end' : '' }}">
            {{ \App\Support\Format::time($message->created_at) }}
            @unless ($mine)
                <x-report-button type="message" :id="$message->id" label="Laporkan" subject="Pesan dari {{ $message->sender?->name }}" class="!px-1 !py-0 text-[11px]" />
            @endunless
        </p>
    </div>
</div>
