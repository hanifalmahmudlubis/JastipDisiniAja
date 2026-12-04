<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-screen bg-ink-50 font-sans text-ink-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel petrol (desktop) — DESIGN.md revisi 5 --}}
        <aside class="hidden bg-ocean-600 p-12 text-ink-50 lg:flex lg:flex-col lg:justify-between">
            <a href="{{ url('/') }}"><x-logo class="text-ink-50" /></a>
            <p class="max-w-md font-display text-[2.8rem] leading-[1.1]">Oleh-oleh dari kota lain, dibawakan oleh yang sedang ke sana.</p>
            <p class="text-sm text-ink-50/80">Jastiper diperiksa admin. Uang langsung ke jastiper, tanpa potongan.</p>
        </aside>

        <div class="relative flex flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
            <a href="{{ url('/') }}" class="lg:hidden"><x-logo class="text-xl" /></a>

            @if (session('error'))
                <div class="mt-6 w-full max-w-md rounded-xl border border-bloom-700/20 bg-bloom-50 p-4 text-sm text-bloom-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="mt-6 w-full max-w-md border border-ink-300 bg-white p-6 sm:p-10">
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
