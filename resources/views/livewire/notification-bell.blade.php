<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <button type="button" x-on:click="open = !open" :aria-expanded="open" aria-haspopup="true"
        class="relative grid size-11 place-items-center rounded-lg text-stone-700 hover:bg-stone-100">
        <x-icon name="bell" label="Notifikasi" class="{{ $unread ? 'origin-top animate-[pop_400ms_ease-out]' : '' }}" />
        @if ($unread > 0)
            <span class="absolute right-1 top-1 grid min-w-5 place-items-center rounded-full bg-gradient-to-r from-amber-500 to-rose-600 px-1 text-[11px] font-bold leading-5 text-white">{{ $unread }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-stone-200">
        <div class="flex items-center justify-between bg-gradient-to-r from-teal-700 to-violet-700 px-4 py-3 text-white">
            <p class="font-bold">Notifikasi</p>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf <button class="text-xs font-semibold underline">Tandai semua dibaca</button></form>
            @endif
        </div>
        <ul class="max-h-96 divide-y divide-stone-100 overflow-y-auto">
            @forelse ($latest as $notification)
                <li>
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button class="flex w-full gap-3 px-4 py-3 text-left transition hover:bg-stone-50 {{ $notification->read_at ? '' : 'bg-teal-50/60' }}">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $notification->read_at ? 'bg-stone-100 text-stone-600' : 'bg-gradient-to-br from-teal-700 to-cyan-700 text-white' }}">
                                <x-icon :name="$notification->data['icon'] ?? 'bell'" class="size-5" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                <span class="block truncate text-xs text-stone-600">{{ $notification->data['body'] ?? '' }}</span>
                                <span class="block text-[11px] text-stone-500">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </button>
                    </form>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-stone-600">Belum ada notifikasi.</li>
            @endforelse
        </ul>
        <a href="{{ route('notifications.index') }}" class="block border-t border-stone-100 px-4 py-2 text-center text-sm font-semibold text-teal-700 hover:bg-stone-50">Lihat semua</a>
    </div>
</div>
