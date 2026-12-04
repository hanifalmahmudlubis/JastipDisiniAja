<div class="mt-2 space-y-2">
    @if ($available === 0)
        <x-button type="button" size="sm" variant="secondary" class="w-full" disabled>Kuota habis</x-button>
    @else
        @if ($variants && ! $compact)
            <label class="sr-only" for="variant-{{ $product->id }}">Varian {{ $product->name }}</label>
            <select id="variant-{{ $product->id }}" wire:model="variant" class="h-9 w-full rounded-lg border-stone-200 text-sm focus:border-teal-700 focus:ring-teal-700">
                <option value="">Pilih varian</option>
                @foreach ($variants as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        @endif
        <div class="flex items-center gap-2">
            @unless ($compact)
                <label class="sr-only" for="qty-{{ $product->id }}">Jumlah</label>
                <input id="qty-{{ $product->id }}" type="number" min="1" max="{{ $available }}" wire:model="qty"
                    class="h-9 w-16 rounded-lg border-stone-200 text-center text-sm tabular-nums focus:border-teal-700 focus:ring-teal-700">
            @endunless
            <button type="button" wire:click="add" wire:loading.attr="disabled"
                class="group/btn relative inline-flex h-9 flex-1 items-center justify-center gap-1 overflow-hidden rounded-lg bg-gradient-to-r from-teal-700 to-cyan-700 px-3 text-sm font-semibold text-white shadow-md shadow-teal-700/20 transition-all hover:-translate-y-0.5 active:scale-95 disabled:opacity-60">
                <span wire:loading.remove wire:target="add" class="inline-flex items-center gap-1"><x-icon name="plus" class="size-4 transition-transform group-hover/btn:rotate-90" /> Titip</span>
                <span wire:loading wire:target="add" class="inline-flex items-center gap-1">Menambah…</span>
            </button>
        </div>
    @endif
</div>
