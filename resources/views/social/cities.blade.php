<x-app-layout title="Langganan kota">
    <h1 class="text-xl font-bold md:text-2xl">Langganan kota tujuan</h1>
    <p class="text-sm text-stone-600">Dapat notifikasi setiap ada jastiper yang pergi ke kota ini.</p>

    <form method="POST" x-data="{ city: '' }" :action="city ? '{{ url('/me/cities') }}/' + city : '#'" class="mt-5 flex max-w-lg gap-2">
        @csrf
        <label for="city-pick" class="sr-only">Pilih kota</label>
        <select id="city-pick" x-model="city" class="h-11 flex-1 rounded-xl border-stone-200 focus:border-teal-700 focus:ring-teal-700">
            <option value="">Pilih kota…</option>
            @foreach ($cities as $id => $name) <option value="{{ $id }}">{{ $name }}</option> @endforeach
        </select>
        <x-button ::disabled="!city">Langganan</x-button>
    </form>

    @if ($subscribed->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada kota" class="mt-6" description="Pilih kota yang sering kamu titipi, mis. Bandung atau Yogyakarta." />
    @else
        <div class="mt-6 flex flex-wrap gap-2 stagger">
            @foreach ($subscribed as $city)
                <form method="POST" action="{{ route('cities.unsubscribe', $city) }}" class="inline-flex">
                    @csrf @method('DELETE')
                    <button class="group inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-inset transition hover:-translate-y-0.5 {{ \App\Support\Palette::chip($city->name) }}">
                        {{ $city->name }} <x-icon name="x-mark" class="size-4 transition group-hover:rotate-90" label="Berhenti langganan {{ $city->name }}" />
                    </button>
                </form>
            @endforeach
        </div>
    @endif
</x-app-layout>
