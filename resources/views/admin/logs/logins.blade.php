<x-layouts.admin title="Log Login">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Log login</h1>
        @include('admin.logs._tabs')
    </header>

    @if ($suspiciousIps->isNotEmpty() || $suspiciousEmails->isNotEmpty())
        <section class="rounded-2xl border border-red-700/20 bg-red-50 p-5 animate-fade-up" aria-labelledby="mencurigakan">
            <h2 id="mencurigakan" class="flex items-center gap-2 font-bold text-red-700"><x-icon name="exclamation-triangle" class="size-5" /> Banyak login gagal (24 jam terakhir)</h2>
            <div class="mt-3 grid gap-4 text-sm md:grid-cols-2">
                <ul class="space-y-1">
                    @foreach ($suspiciousIps as $row)
                        <li><a href="{{ route('admin.login-logs.index', ['ip' => $row->ip]) }}" class="font-mono font-semibold text-red-700 underline">{{ $row->ip }}</a> — {{ $row->failures }} gagal, {{ $row->emails }} email berbeda</li>
                    @endforeach
                </ul>
                <ul class="space-y-1">
                    @foreach ($suspiciousEmails as $row)
                        <li><a href="{{ route('admin.login-logs.index', ['email' => $row->email]) }}" class="font-semibold text-red-700 underline">{{ $row->email }}</a> — {{ $row->failures }} gagal</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <form method="GET" class="grid gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 md:grid-cols-[1fr_200px_180px_auto] md:items-end">
        <x-input name="email" label="Email" :value="$filters['email'] ?? ''" />
        <x-input name="ip" label="IP" :value="$filters['ip'] ?? ''" />
        <x-select name="result" label="Hasil" placeholder="Semua" :value="$filters['result'] ?? ''" :options="['success' => 'Berhasil', 'failed' => 'Gagal']" />
        <x-button>Terapkan</x-button>
    </form>

    @if ($attempts->isEmpty())
        <x-empty-state icon="shield-check" title="Belum ada percobaan login" />
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <table class="min-w-full text-sm">
                <thead class="border-b border-stone-200 text-left text-xs text-stone-600">
                    <tr><th class="px-4 py-3 font-semibold">Waktu</th><th class="px-4 py-3 font-semibold">Email</th><th class="px-4 py-3 font-semibold">IP</th><th class="px-4 py-3 font-semibold">Hasil</th><th class="px-4 py-3 font-semibold">Perangkat</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($attempts as $attempt)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Support\Format::datetime($attempt->created_at) }}</td>
                            <td class="px-4 py-3">{{ $attempt->email }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $attempt->ip }}</td>
                            <td class="px-4 py-3 font-semibold {{ $attempt->success ? 'text-green-700' : 'text-red-700' }}">{{ $attempt->success ? 'Berhasil' : 'Gagal' }}</td>
                            <td class="max-w-xs truncate px-4 py-3 text-xs text-stone-600" title="{{ $attempt->user_agent }}">{{ $attempt->user_agent }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $attempts->links() }}
    @endif
</x-layouts.admin>
