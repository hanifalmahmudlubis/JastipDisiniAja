<x-layouts.admin title="Verifikasi Penjual">
    <header class="flex items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Verifikasi Penjual</h1>
            <p class="text-sm text-stone-600">{{ $applications->total() }} pengajuan menunggu, yang paling lama di atas.</p>
        </div>
    </header>

    @if ($applications->isEmpty())
        <x-empty-state icon="shield-check" title="Antrean kosong" description="Semua pengajuan penjual sudah diproses." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
            <table class="min-w-full text-sm">
                <thead class="border-b border-stone-200 text-left text-xs text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Toko</th>
                        <th class="px-4 py-3 font-semibold">Pemohon</th>
                        <th class="px-4 py-3 font-semibold">Kota</th>
                        <th class="px-4 py-3 font-semibold">Dikirim</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($applications as $application)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $application->shop_name }}</td>
                            <td class="px-4 py-3">{{ $application->user->name }}<span class="block text-xs text-stone-600">{{ $application->user->email }}</span></td>
                            <td class="px-4 py-3">{{ $application->city?->name ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ \App\Support\Format::datetime($application->submitted_at) }}</td>
                            <td class="px-4 py-3 text-right">
                                <x-button :href="route('admin.seller-applications.show', $application)" variant="secondary" size="sm">Tinjau</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $applications->links() }}
    @endif
</x-layouts.admin>
