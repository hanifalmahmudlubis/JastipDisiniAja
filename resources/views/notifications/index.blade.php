<x-app-layout title="Notifikasi">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold md:text-2xl">Notifikasi</h1>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf <x-button variant="secondary" size="sm">Tandai semua dibaca</x-button></form>
    </div>

    @if ($notifications->isEmpty())
        <x-empty-state icon="bell" title="Belum ada notifikasi" class="mt-6" description="Kabar status pesanan, pesan baru, dan trip dari jastiper favoritmu muncul di sini." />
    @else
        <ul class="mt-6 space-y-2 ">
            @foreach ($notifications as $notification)
                <li>
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button class="flex w-full items-start gap-3 rounded-xl p-4 text-left shadow-sm ring-1 transition hover: {{ $notification->read_at ? 'bg-white ring-ink-200' : 'bg-ocean-50 ring-ocean-700/20' }}">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ocean-700 text-white"><x-icon :name="$notification->data['icon'] ?? 'bell'" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                <span class="block text-sm text-ink-700">{{ $notification->data['body'] ?? '' }}</span>
                                <span class="block text-xs text-ink-500">{{ \App\Support\Format::datetime($notification->created_at) }}</span>
                            </span>
                            @unless ($notification->read_at) <span class="mt-1 size-2.5 shrink-0 rounded-full bg-bloom-600 " aria-label="Belum dibaca"></span> @endunless
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</x-app-layout>
