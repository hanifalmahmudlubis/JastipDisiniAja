@php($types = array_flip(\App\Services\ReportService::TYPES))
<x-layouts.admin title="Laporan">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Laporan</h1>
        <nav class="flex flex-wrap gap-2" aria-label="Status laporan">
            <a href="{{ route('admin.reports.index') }}" @class(['rounded-full px-4 py-2 text-sm font-semibold transition-all', 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white shadow-md' => ! $status, 'bg-white text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5' => $status])>Perlu ditangani</a>
            @foreach (\App\Enums\ReportStatus::cases() as $case)
                <a href="{{ route('admin.reports.index', ['status' => $case->value]) }}" @class(['rounded-full px-4 py-2 text-sm font-semibold transition-all', 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white shadow-md' => $status === $case->value, 'bg-white text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5' => $status !== $case->value])>{{ $case->label() }}</a>
            @endforeach
        </nav>
    </header>

    @if ($reports->isEmpty())
        <x-empty-state icon="flag" title="Tidak ada laporan" description="Laporan baru dari pengguna muncul di sini, yang paling lama di atas." />
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <table class="min-w-full text-sm">
                <thead class="border-b border-stone-200 text-left text-xs text-stone-600">
                    <tr><th class="px-4 py-3 font-semibold">Dilaporkan</th><th class="px-4 py-3 font-semibold">Jenis</th><th class="px-4 py-3 font-semibold">Alasan</th><th class="px-4 py-3 font-semibold">Pelapor</th><th class="px-4 py-3 font-semibold">Status</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody class="stagger divide-y divide-stone-100">
                    @foreach ($reports as $report)
                        <tr class="transition-colors hover:bg-teal-50/40">
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Support\Format::datetime($report->created_at) }}</td>
                            <td class="px-4 py-3 capitalize">{{ $types[$report->reportable_type] ?? class_basename($report->reportable_type) }}</td>
                            <td class="px-4 py-3">{{ $report->reason->label() }}</td>
                            <td class="px-4 py-3">{{ $report->reporter?->name }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$report->status" /></td>
                            <td class="px-4 py-3 text-right"><x-button :href="route('admin.reports.show', $report)" variant="secondary" size="sm">Tinjau</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $reports->links() }}
    @endif
</x-layouts.admin>
