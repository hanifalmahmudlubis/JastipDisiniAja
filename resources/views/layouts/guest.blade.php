<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-screen bg-ink-50 font-sans text-ink-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel kuning dengan contoh tiket (desktop) --}}
        <aside class="hidden bg-sun-400 p-12 lg:flex lg:flex-col lg:justify-between">
            <a href="{{ url('/') }}"><x-logo /></a>
            <div class="max-w-md">
                <p class="font-display text-[2.6rem] font-extrabold leading-[1.05] tracking-tight text-ink-900">Barang dari kota lain, dibawakan orang yang memang ke sana.</p>
                <div class="mt-10 rotate-[-2deg] rounded-[14px] border-2 border-ink-900 bg-white p-5" aria-hidden="true">
                    <div class="flex items-end justify-between">
                        <div><p class="font-display text-4xl font-extrabold text-ink-900">KNO</p><p class="text-xs text-ink-600">Medan</p></div>
                        <span class="mb-5 h-0 flex-1 border-t-2 border-dotted border-ink-300 mx-4"></span>
                        <div class="text-right"><p class="font-display text-4xl font-extrabold text-ocean-600">BDO</p><p class="text-xs text-ink-600">Bandung</p></div>
                    </div>
                    <div class="my-4 border-t-2 border-dashed border-ink-200"></div>
                    <p class="text-sm text-ink-700">Bolu susu, kaos Cihampelas, sambal botol</p>
                </div>
            </div>
            <p class="text-sm text-ink-800">Jastiper diperiksa admin. Uang langsung ke jastiper, tanpa potongan.</p>
        </aside>

        <div class="relative flex flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
            <a href="{{ url('/') }}" class="lg:hidden"><x-logo class="text-xl" /></a>

            @if (session('error'))
                <div class="mt-6 w-full max-w-md rounded-xl border border-bloom-700/20 bg-bloom-50 p-4 text-sm text-bloom-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="mt-6 w-full max-w-md rounded-[14px] border border-ink-200 bg-white p-6 sm:p-8">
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
