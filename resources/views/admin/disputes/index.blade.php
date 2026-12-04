<x-layouts.admin title="Sengketa">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Sengketa</h1>
        <nav class="flex flex-wrap gap-2" aria-label="Status sengketa">
            <a href="{{ route('admin.disputes.index') }}" @class(['rounded-full px-4 py-2 text-sm font-semibold transition-all', 'bg-gradient-to-r from-rose-700 to-red-700 text-white shadow-md' => ! $status, 'bg-white text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5' => $status])>Belum diputuskan</a>
            @foreach (\App\Enums\DisputeStatus::cases() as $case)
                <a href="{{ route('admin.disputes.index', ['status' => $case->value]) }}" @class(['rounded-full px-4 py-2 text-sm font-semibold transition-all', 'bg-gradient-to-r from-rose-700 to-red-700 text-white shadow-md' => $status === $case->value, 'bg-white text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5' => $status !== $case->value])>{{ $case->label() }}</a>
            @endforeach
        </nav>
    </header>

    @if ($disputes->isEmpty())
        <x-empty-state icon="exclamation-triangle" title="Tidak ada sengketa" description="Sengketa yang dibuka pembeli/penjual muncul di sini, yang paling lama di atas." />
    @else
        <ul class="stagger space-y-3">
            @foreach ($disputes as $dispute)
                <li>
                    <a href="{{ route('admin.disputes.show', $dispute) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                        <div class="text-sm">
                            <p class="font-mono font-semibold">{{ $dispute->order?->code }}</p>
                            <p class="text-stone-600">{{ $dispute->order?->buyer?->name }} vs {{ $dispute->order?->seller?->name }} · dibuka {{ \App\Support\Format::datetime($dispute->created_at) }}</p>
                            <p class="mt-1 line-clamp-1 text-stone-700">{{ $dispute->description }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-price :amount="$dispute->order?->grand_total ?? 0" />
                            <x-status-badge :status="$dispute->status" />
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $disputes->links() }}
    @endif
</x-layouts.admin>
