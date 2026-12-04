<x-layouts.admin title="Kata Terlarang">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Master data</h1>
        @include('admin.master._tabs')
    </header>

    <form method="POST" action="{{ route('admin.master.banned-words.store') }}" class="flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
        @csrf
        <x-input name="word" label="Kata/frasa terlarang" required hint="Produk yang nama/deskripsinya memuat kata ini ditahan untuk ditinjau admin." wrapper-class="min-w-0 flex-1" />
        <x-button>Tambah</x-button>
    </form>

    @if ($words->isEmpty())
        <x-empty-state icon="shield-check" title="Belum ada kata terlarang" />
    @else
        <ul class="stagger flex flex-wrap gap-2">
            @foreach ($words as $word)
                <li class="inline-flex items-center gap-1 rounded-full bg-white py-1 pl-3 pr-1 text-sm font-semibold shadow-sm ring-1 ring-stone-200">
                    {{ $word->word }}
                    <form method="POST" action="{{ route('admin.master.banned-words.destroy', $word) }}">
                        @csrf @method('DELETE')
                        <button class="grid size-7 place-items-center rounded-full text-stone-600 hover:bg-red-50 hover:text-red-700"><x-icon name="x-mark" class="size-4" label="Hapus {{ $word->word }}" /></button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
