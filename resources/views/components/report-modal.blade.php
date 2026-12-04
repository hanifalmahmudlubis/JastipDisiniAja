{{-- Satu modal laporan per halaman; diisi lewat event "open-report" dari <x-report-button>. PRD §5.11. --}}
<div x-data="{ open: false, type: '', id: 0, subject: '' }"
    x-on:open-report.window="type = $event.detail.type; id = $event.detail.id; subject = $event.detail.subject || ''; open = true; $nextTick(() => $refs.reason.focus())"
    x-on:keydown.escape.window="open = false"
    x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
    role="dialog" aria-modal="true" aria-labelledby="report-title">
    <div class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm" x-on:click="open = false" x-show="open" x-transition.opacity></div>
    <div x-trap.noscroll="open" x-show="open"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        class="relative w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
        <h2 id="report-title" class="flex items-center gap-2 text-lg font-semibold"><x-icon name="flag" class="size-5 text-red-700" /> Laporkan</h2>
        <p class="mt-1 text-sm text-stone-600" x-show="subject" x-text="subject"></p>
        <form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="type" :value="type">
            <input type="hidden" name="id" :value="id">
            <div class="space-y-1">
                <label for="report-reason" class="block text-sm font-medium">Alasan</label>
                <select id="report-reason" name="reason" x-ref="reason" required class="block h-11 w-full rounded-lg border-stone-200 text-sm focus:border-teal-700 focus:ring-teal-700">
                    @foreach (\App\Enums\ReportReason::cases() as $reason)
                        <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                    @endforeach
                </select>
            </div>
            <x-textarea name="description" id="report-description" label="Penjelasan" rows="3" maxlength="1000" hint="Wajib bila memilih “Lainnya”." />
            <x-input name="evidence" id="report-evidence" type="file" label="Bukti (opsional)" accept="image/jpeg,image/png,image/webp" class="h-auto py-2" />
            <p class="text-xs text-stone-600">Identitasmu tidak ditampilkan ke pihak yang dilaporkan.</p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button type="button" variant="ghost" x-on:click="open = false">Batal</x-button>
                <x-button variant="danger">Kirim laporan</x-button>
            </div>
        </form>
    </div>
</div>
