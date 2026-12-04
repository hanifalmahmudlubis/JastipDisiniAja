<x-layouts.admin title="Laporan #{{ $report->id }}">
    <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700"><x-icon name="arrow-left" class="size-4" /> Semua laporan</a>

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">{{ $targetLabel }}</h1>
            <p class="text-sm text-stone-600">Dilaporkan {{ $report->reporter?->name }} · {{ \App\Support\Format::datetime($report->created_at) }}@if ($others) · <span class="font-semibold text-red-700">{{ $others }} laporan lain untuk konten yang sama</span>@endif</p>
        </div>
        <x-status-badge :status="$report->status" class="text-sm" />
    </header>

    <div class="grid gap-4 lg:grid-cols-[2fr_1fr]">
        <section class="space-y-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <p><span class="font-semibold">Alasan:</span> {{ $report->reason->label() }}</p>
            @if ($report->description) <p class="whitespace-pre-line rounded-xl bg-stone-50 p-3 text-sm">{{ $report->description }}</p> @endif

            @if ($target instanceof \App\Models\Message)
                <blockquote class="rounded-xl border-l-4 border-violet-700 bg-violet-50 p-3 text-sm">
                    {{ $target->body ?? '(gambar)' }}
                    <span class="mt-1 block text-xs text-stone-600">{{ \App\Support\Format::datetime($target->created_at) }}</span>
                </blockquote>
            @elseif ($target instanceof \App\Models\Review)
                <blockquote class="rounded-xl border-l-4 border-amber-700 bg-amber-50 p-3 text-sm">
                    <x-rating-stars :value="$target->rating" /> {{ $target->comment }}
                    @if ($target->is_hidden) <span class="mt-1 block text-xs font-semibold">Sudah disembunyikan.</span> @endif
                </blockquote>
            @endif

            <div class="flex flex-wrap gap-2">
                @if ($targetLink)
                    <x-button :href="$targetLink" variant="secondary" size="sm" target="_blank" rel="noopener">
                        {{ $target instanceof \App\Models\Message ? 'Buka percakapan (tercatat di audit log)' : 'Buka konten' }}
                    </x-button>
                @endif
                @if ($report->evidence_path)
                    <x-button :href="route('files.report-evidence', $report)" variant="ghost" size="sm" target="_blank" rel="noopener">Lihat bukti</x-button>
                @endif
            </div>
            <p class="text-xs text-stone-600">Untuk menindak: sembunyikan konten lewat menu Moderasi, atau tangguhkan/blokir user di menu Users.</p>
        </section>

        <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="space-y-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            @csrf
            <h2 class="font-bold">Tindak lanjut</h2>
            <x-select name="status" label="Status" :value="$report->status === \App\Enums\ReportStatus::Open ? 'reviewing' : $report->status"
                :options="['reviewing' => 'Sedang ditinjau', 'resolved' => 'Selesai (sudah ditindak)', 'rejected' => 'Ditolak (tidak melanggar)']" />
            <x-textarea name="note" label="Catatan untuk pelapor" :value="$report->resolution_note" rows="3" hint="Wajib bila selesai/ditolak." />
            <x-button class="w-full">Simpan</x-button>
            @if ($report->handler)
                <p class="text-xs text-stone-600">Terakhir ditangani {{ $report->handler->name }}, {{ \App\Support\Format::datetime($report->handled_at) }}</p>
            @endif
        </form>
    </div>
</x-layouts.admin>
