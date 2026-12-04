@php
    use App\Enums\OrderStatus as S;
    $next = [
        S::WaitingVerification->value => 'Cek bukti transfer',
        S::Paid->value => 'Belanjakan & unggah struk',
        S::Purchased->value => 'Kirim / siapkan diambil',
    ];
    $steps = [
        ['done' => $hasPickupPoints, 'title' => 'Tambah titik ambil', 'text' => 'Opsional — tempat pembeli mengambil barang. Lewati bila hanya kirim kurir.', 'href' => route('seller.pickup-points.create'), 'cta' => 'Tambah titik ambil'],
        ['done' => $hasTrips, 'title' => 'Buat jastip', 'text' => 'Isi kota tujuan, tanggal berangkat, dan batas tutup pesanan.', 'href' => route('seller.trips.create'), 'cta' => 'Buat jastip'],
        ['done' => $hasPublished, 'title' => 'Tambah barang lalu publikasikan', 'text' => 'Buka jastipmu, tambahkan barang titipan, lalu tekan "Publikasikan".', 'href' => route('seller.trips.index'), 'cta' => 'Buka Jastip Saya'],
    ];
@endphp
<x-layouts.seller title="Toko Saya">
    <header>
        <h1 class="text-2xl font-bold">Halo, {{ $profile?->shop_name }}</h1>
        <p class="text-sm text-ink-600">Yang perlu kamu kerjakan ada di bawah ini.</p>
    </header>

    @unless ($hasPublished)
        <section class="rounded-xl border border-ocean-200 bg-white p-5" aria-labelledby="mulai">
            <h2 id="mulai" class="font-bold">Mulai jastip pertamamu</h2>
            <ol class="mt-4 space-y-4">
                @foreach ($steps as $i => $step)
                    <li class="flex gap-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full text-sm font-bold {{ $step['done'] ? 'bg-ocean-700 text-white' : 'bg-ink-100 text-ink-700' }}">
                            @if ($step['done']) <x-icon name="check" class="size-4" label="Selesai" /> @else {{ $i + 1 }} @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold {{ $step['done'] ? 'text-ink-500 line-through' : '' }}">{{ $step['title'] }}</p>
                            <p class="text-sm text-ink-600">{{ $step['text'] }}</p>
                            @unless ($step['done'])
                                <a href="{{ $step['href'] }}" class="mt-1 inline-block text-sm font-semibold text-ocean-700 hover:underline">{{ $step['cta'] }}</a>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endunless

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($cards as $card)
            <a href="{{ route('seller.orders.index', ['status' => $card['status']->value]) }}"
                class="rounded-xl border border-mist-200 bg-mist-50 p-4 transition-colors hover:border-ocean-700">
                <p class="text-sm text-ink-600">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $card['count'] ? 'text-ocean-800' : 'text-ink-400' }}">{{ $card['count'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="rounded-xl border border-ink-200 bg-white" aria-labelledby="tindakan">
        <div class="flex items-center justify-between border-b border-ink-100 px-5 py-3">
            <h2 id="tindakan" class="font-bold">Perlu tindakan sekarang</h2>
            <a href="{{ route('seller.orders.index') }}" class="text-sm font-semibold text-ocean-700 hover:underline">Semua pesanan</a>
        </div>
        @forelse ($todo as $order)
            <a href="{{ route('seller.orders.show', $order) }}" class="flex flex-col gap-2 border-b border-ink-100 px-5 py-3 last:border-0 hover:bg-ink-50 sm:flex-row sm:items-center sm:gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold tabular-nums">{{ $order->code }} <span class="font-normal text-ink-600">dari {{ $order->buyer?->name }}</span></p>
                    <p class="truncate text-sm text-ink-600">{{ $order->trip?->title }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <x-status-badge :status="$order->status" />
                    <span class="text-sm font-semibold text-ocean-700">{{ $next[$order->status->value] ?? 'Buka' }}</span>
                </div>
            </a>
        @empty
            <p class="px-5 py-6 text-sm text-ink-600">Tidak ada pesanan yang menunggu. Pesanan baru juga muncul di lonceng notifikasi.</p>
        @endforelse
    </section>

    <section class="space-y-3" aria-labelledby="aktif">
        <div class="flex items-center justify-between">
            <h2 id="aktif" class="font-bold">Jastip aktif</h2>
            <a href="{{ route('seller.trips.index') }}" class="text-sm font-semibold text-ocean-700 hover:underline">Semua jastip</a>
        </div>
        @forelse ($activeTrips as $trip)
            @php
                $quota = (int) $trip->products_sum_quota;
                $sold = (int) $trip->products_sum_sold_count;
                $pct = $quota > 0 ? min(100, (int) round($sold / $quota * 100)) : 0;
            @endphp
            <a href="{{ route('seller.trips.show', $trip) }}" class="block rounded-xl border border-ink-200 bg-white p-4 transition-colors hover:border-ocean-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">{{ $trip->title }}</p>
                    <x-status-badge :status="$trip->status" />
                </div>
                <p class="text-sm text-ink-600">Ke {{ $trip->destinationCity->name }} · {{ $trip->active_orders_count }} pesanan</p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-ink-100" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kuota terisi">
                    <div class="h-full rounded-full bg-ocean-600" style="width: {{ $pct }}%"></div>
                </div>
                <p class="mt-1 text-xs text-ink-600">{{ $sold }} dari {{ $quota }} kuota barang terisi ({{ $pct }}%)</p>
            </a>
        @empty
            <x-empty-state icon="calendar" title="Belum ada jastip aktif" description="Buat jastip, tambahkan barang, lalu publikasikan supaya pembeli bisa menitip."
                action-label="Buat Jastip Baru" :action-href="route('seller.trips.create')" />
        @endforelse
    </section>
</x-layouts.seller>
