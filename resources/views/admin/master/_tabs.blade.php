<nav class="flex flex-wrap gap-2" aria-label="Master data">
    @foreach (['admin.master.categories.index' => 'Kategori', 'admin.master.banned-words.index' => 'Kata terlarang', 'admin.master.cities.index' => 'Kota'] as $route => $label)
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
            class="rounded-full px-4 py-2 text-sm font-semibold transition-all {{ request()->routeIs($route) ? 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white shadow-md' : 'bg-white text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5' }}">{{ $label }}</a>
    @endforeach
</nav>
