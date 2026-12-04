<x-layouts.admin title="Audit Log">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Audit log</h1>
        @include('admin.logs._tabs')
    </header>

    <form method="GET" class="grid gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 md:grid-cols-[1fr_auto] md:items-end">
        <x-select name="action" label="Aksi" placeholder="Semua aksi" :value="$filters['action'] ?? ''" :options="$actions->mapWithKeys(fn ($a) => [$a => $a])->all()" />
        <x-button>Terapkan</x-button>
    </form>

    @if ($logs->isEmpty())
        <x-empty-state icon="receipt" title="Belum ada catatan" description="Aksi admin & perubahan penting akan tercatat di sini." />
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <table class="min-w-full text-sm">
                <thead class="border-b border-stone-200 text-left text-xs text-stone-600">
                    <tr><th class="px-4 py-3 font-semibold">Waktu</th><th class="px-4 py-3 font-semibold">Aktor</th><th class="px-4 py-3 font-semibold">Aksi</th><th class="px-4 py-3 font-semibold">Target</th><th class="px-4 py-3 font-semibold">Perubahan</th><th class="px-4 py-3 font-semibold">IP</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Support\Format::datetime($log->created_at) }}</td>
                            <td class="px-4 py-3">{{ $log->actor?->name ?? 'Sistem' }}</td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $log->action }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->target_type ? class_basename($log->target_type).' #'.$log->target_id : '-' }}</td>
                            <td class="px-4 py-3 text-xs">
                                @foreach ((array) $log->new_values as $key => $value)
                                    <span class="block"><span class="text-stone-600">{{ $key }}:</span>
                                        @if (isset($log->old_values[$key]) && ! is_array($log->old_values[$key]))<s class="text-stone-600">{{ $log->old_values[$key] }}</s> → @endif
                                        {{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value }}</span>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->ip }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    @endif
</x-layouts.admin>
