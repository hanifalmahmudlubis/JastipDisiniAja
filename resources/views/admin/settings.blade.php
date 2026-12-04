<x-layouts.admin title="Pengaturan">
    <header>
        <h1 class="text-xl font-bold md:text-2xl">Pengaturan</h1>
        <p class="text-sm text-stone-600">Berlaku langsung untuk seluruh platform. Setiap perubahan tercatat di audit log.</p>
    </header>

    @if ($values['maintenance_mode'])
        <p class="flex items-center gap-2 rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-700 ring-1 ring-amber-700/20"><x-icon name="exclamation-triangle" class="size-5" /> Mode maintenance sedang aktif.</p>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')
        <section class="stagger grid gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 md:grid-cols-2">
            @foreach ($fields as $key => [$label, $type, $min, $max, $hint])
                @continue($type === 'bool')
                <x-input :name="$key" type="number" :label="$label" :value="$values[$key]" :min="$min" :max="$max" :hint="$hint" required />
            @endforeach
        </section>

        <section class="space-y-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            @foreach ($fields as $key => [$label, $type, , , $hint])
                @continue($type !== 'bool')
                <label class="flex cursor-pointer items-start justify-between gap-4 rounded-xl p-2 hover:bg-stone-50" x-data="{ on: @js((bool) old($key, $values[$key])) }">
                    <span>
                        <span class="block font-semibold">{{ $label }}</span>
                        <span class="block text-sm text-stone-600">{{ $hint }}</span>
                    </span>
                    <input type="hidden" name="{{ $key }}" value="0">
                    <input type="checkbox" name="{{ $key }}" value="1" class="peer sr-only" x-model="on" @checked(old($key, $values[$key]))>
                    <span aria-hidden="true" class="relative mt-1 h-6 w-11 shrink-0 rounded-full bg-stone-300 transition-colors duration-200 peer-checked:bg-teal-700 peer-focus-visible:ring-2 peer-focus-visible:ring-teal-700 peer-focus-visible:ring-offset-2">
                        <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition-transform duration-200" :class="on && 'translate-x-5'"></span>
                    </span>
                </label>
            @endforeach
        </section>

        <x-button>Simpan pengaturan</x-button>
    </form>
</x-layouts.admin>
