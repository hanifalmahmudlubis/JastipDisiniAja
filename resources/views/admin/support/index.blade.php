<x-layouts.admin title="Bantuan">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Inbox bantuan</h1>
        <nav class="flex gap-2" aria-label="Status percakapan">
            @foreach (['open' => 'Terbuka', 'closed' => 'Ditutup'] as $value => $label)
                <a href="{{ route('admin.support.index', ['status' => $value]) }}" @class(['rounded-full px-4 py-2 text-sm font-semibold transition-all', 'bg-ocean-700 text-white ' => $status->value === $value, 'bg-white text-ink-700 ring-1 ring-ink-200 ' => $status->value !== $value])>{{ $label }}</a>
            @endforeach
        </nav>
    </header>

    @if ($conversations->isEmpty())
        <x-empty-state icon="inbox" title="Inbox kosong" description="Pesan &quot;Hubungi Admin&quot; dari pengguna muncul di sini." />
    @else
        <ul class="space-y-3">
            @foreach ($conversations as $conversation)
                @php($requester = $conversation->users->first())
                @php($last = $conversation->messages->first())
                <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 border border-ink-200 transition-all duration-200 hover:">
                    <a href="{{ route('chat.show', $conversation) }}" class="min-w-0 flex-1 text-sm">
                        <p class="font-semibold">{{ $conversation->subject ?? 'Tanpa judul' }}</p>
                        <p class="text-ink-600">{{ $requester?->name }} · {{ $requester?->email }}</p>
                        @if ($last)
                            <p class="mt-1 line-clamp-1 text-ink-700">{{ $last->body ?? '(gambar)' }}</p>
                        @endif
                        <p class="mt-1 text-xs text-ink-600">{{ $conversation->last_message_at ? \App\Support\Format::datetime($conversation->last_message_at) : \App\Support\Format::datetime($conversation->created_at) }}</p>
                    </a>
                    <div class="flex gap-2">
                        <x-button :href="route('chat.show', $conversation)" size="sm">Balas</x-button>
                        @if ($status === \App\Enums\ConversationStatus::Open)
                            <form method="POST" action="{{ route('admin.support.close', $conversation) }}">@csrf<x-button variant="ghost" size="sm">Tutup</x-button></form>
                        @else
                            <form method="POST" action="{{ route('admin.support.reopen', $conversation) }}">@csrf<x-button variant="ghost" size="sm">Buka lagi</x-button></form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $conversations->links() }}
    @endif
</x-layouts.admin>
