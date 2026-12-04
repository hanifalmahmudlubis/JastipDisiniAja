<x-app-layout title="Jastiper yang diikuti">
    <h1 class="text-xl font-bold md:text-2xl">Jastiper yang kamu ikuti</h1>
    @if ($sellers->isEmpty())
        <x-empty-state icon="users" title="Belum mengikuti siapa pun" class="mt-6" description="Ikuti jastiper favoritmu supaya dapat kabar setiap trip baru." action-label="Cari trip" :action-href="route('trips.index')" />
    @else
        <ul class="mt-6 grid gap-3 sm:grid-cols-2 stagger">
            @foreach ($sellers as $seller)
                <li class="flex items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-md">
                    <a href="{{ route('sellers.show', $seller) }}"><x-seller-badge :seller="$seller" /></a>
                    <form method="POST" action="{{ route('sellers.unfollow', $seller) }}">@csrf @method('DELETE') <x-button variant="ghost" size="sm">Berhenti</x-button></form>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
