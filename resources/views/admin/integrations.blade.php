<x-layouts.admin title="Integrasi">
    <header>
        <h1 class="text-xl font-bold md:text-2xl">Integrasi</h1>
        <p class="text-sm text-ink-600">Driver dipilih lewat <code class="rounded bg-ink-100 px-1">PAYMENT_DRIVER</code> / <code class="rounded bg-ink-100 px-1">SHIPPING_DRIVER</code> di .env. API key tidak pernah ditampilkan di panel ini.</p>
    </header>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach (['Pembayaran' => $payment, 'Pengiriman' => $shipping] as $title => $group)
            <section class="overflow-hidden rounded-xl bg-white border border-ink-200 ">
                <div class="flex items-center justify-between border-b border-ink-200 bg-ink-50 px-5 py-3">
                    <h2 class="font-bold">{{ $title }}</h2>
                    <span class="rounded-full bg-ocean-50 px-3 py-0.5 text-sm font-semibold text-ocean-800">Aktif: {{ $group['active'] }}</span>
                </div>
                <ul class="divide-y divide-ink-100">
                    @foreach ($group['drivers'] as $name => $ready)
                        <li class="flex items-center justify-between px-5 py-3 text-sm">
                            <span class="font-semibold">{{ $name }} @if ($name === $group['active']) <span class="ml-1 text-xs text-ocean-700">(dipakai)</span> @endif</span>
                            @if ($name === 'manual')
                                <span class="text-ink-600">Tanpa API</span>
                            @elseif ($ready)
                                <span class="inline-flex items-center gap-1 font-semibold text-ocean-700"><x-icon name="check" class="size-4" /> Key terisi</span>
                            @else
                                <span class="font-semibold text-sun-700">Belum dikonfigurasi</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @php($activeReady = $group['drivers'][$group['active']] ?? false)
                @unless ($activeReady)
                    <div class="border-t border-bloom-700/10 bg-bloom-50 px-5 py-3 text-sm text-bloom-700">Driver aktif belum dikonfigurasi — transaksi akan gagal dengan pesan konfigurasi. Isi key atau kembalikan ke "manual".</div>
                @endunless
            </section>
        @endforeach
    </div>

    <section class="space-y-3">
        <h2 class="text-lg font-bold">50 log webhook terakhir</h2>
        @if ($logs->isEmpty())
            <x-empty-state icon="link" title="Belum ada webhook masuk" description="Log muncul setelah provider API mengirim notifikasi ke /webhooks/…" />
        @else
            <div class="overflow-x-auto rounded-xl bg-white border border-ink-200">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-ink-200 text-left text-xs text-ink-600">
                        <tr><th class="px-4 py-2">Waktu</th><th class="px-4 py-2">Sumber</th><th class="px-4 py-2">Provider</th><th class="px-4 py-2">Event</th><th class="px-4 py-2">Ref</th><th class="px-4 py-2">Signature</th><th class="px-4 py-2">Diproses</th><th class="px-4 py-2">Catatan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2">{{ \App\Support\Format::datetime($log->created_at) }}</td>
                                <td class="px-4 py-2">{{ $log->source }}</td>
                                <td class="px-4 py-2">{{ $log->provider }}</td>
                                <td class="px-4 py-2">{{ $log->event ?? '-' }}</td>
                                <td class="px-4 py-2 font-mono text-xs">{{ $log->provider_ref ?? '-' }}</td>
                                <td class="px-4 py-2">
                                    @if ($log->signature_valid) <span class="font-semibold text-ocean-700">Valid</span> @else <span class="font-semibold text-bloom-700">Ditolak</span> @endif
                                </td>
                                <td class="px-4 py-2">{{ $log->processed_at ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-2 text-xs text-ink-600">{{ $log->error }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
