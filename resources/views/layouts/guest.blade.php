<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-screen bg-ink-50 font-sans text-ink-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel hijau tua (desktop) — DESIGN.md revisi 6 --}}
        <aside class="m-4 hidden flex-col justify-between rounded-3xl bg-ocean-900 p-12 text-white lg:flex">
            <a href="{{ url('/') }}" class="w-fit rounded-2xl bg-white p-2 pr-3"><x-logo /></a>
            <div>
                <p class="font-display text-5xl font-extrabold uppercase leading-[0.95] tracking-tight">Titip oleh-oleh dari kota mana saja</p>
                <ul class="mt-8 space-y-3 text-sun-200">
                    <li class="flex items-center gap-3"><x-icon name="shield-check" class="size-5" /> Jastiper diperiksa admin</li>
                    <li class="flex items-center gap-3"><x-icon name="receipt" class="size-5" /> Uang langsung ke jastiper, tanpa potongan</li>
                    <li class="flex items-center gap-3"><x-icon name="truck" class="size-5" /> Pantau pesanan sampai tiba</li>
                </ul>
            </div>
            <p class="text-sm text-white/70">© {{ now('Asia/Jakarta')->year }} JastipKu</p>
        </aside>

        <div class="relative flex flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
            <a href="{{ url('/') }}" class="lg:hidden"><x-logo class="text-xl" /></a>

            @if (session('error'))
                <div class="mt-6 w-full max-w-md rounded-xl border border-bloom-700/20 bg-bloom-50 p-4 text-sm text-bloom-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="mt-6 w-full max-w-md rounded-3xl border border-ink-200 bg-white p-6 sm:p-10">
                {{ $slot }}
            </div>

            <p class="mt-6 pb-10 text-xs text-ink-600">
                <a href="{{ url('/') }}" class="underline hover:text-ink-900">Kembali ke beranda</a>
            </p>
        </div>
    </div>
    @livewireScripts
</body>
</html>
