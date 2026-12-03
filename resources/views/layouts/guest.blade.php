<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel warna bergerak (desktop) --}}
        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-teal-700 via-cyan-700 to-violet-700 bg-[length:200%_200%] p-12 text-white animate-gradient-x lg:flex lg:flex-col lg:justify-between">
            <span aria-hidden="true" class="blob -left-16 top-20 size-72 bg-amber-300 opacity-40"></span>
            <span aria-hidden="true" class="blob bottom-10 right-0 size-80 bg-fuchsia-400 opacity-40 [animation-delay:-5s]"></span>
            <a href="{{ url('/') }}" class="relative"><x-logo class="text-white [&_span]:text-white" /></a>
            <div class="relative max-w-md space-y-4 animate-slide-in-left">
                <p class="text-4xl font-extrabold leading-tight tracking-tight">Titip barang dari kota mana pun, tanpa repot.</p>
                <p class="text-lg text-white/90">Jastiper terverifikasi, status pesanan jelas dari bayar sampai diterima, dan chat langsung di aplikasi.</p>
            </div>
            <div class="relative flex gap-3 text-sm font-semibold">
                @foreach (['Bandung', 'Yogyakarta', 'Bali', 'Jakarta'] as $i => $city)
                    <span class="rounded-full bg-white/15 px-3 py-1.5 ring-1 ring-white/30 backdrop-blur animate-fade-up" style="animation-delay: {{ 200 + $i * 120 }}ms">{{ $city }}</span>
                @endforeach
            </div>
        </aside>

        <div class="relative flex flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
            @include('partials.backdrop')
            <a href="{{ url('/') }}" class="lg:hidden"><x-logo class="text-xl" /></a>

            @if (session('error'))
                <div class="mt-6 w-full max-w-md animate-slide-in-right rounded-2xl border border-red-700/20 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="mt-6 w-full max-w-md animate-fade-up rounded-2xl bg-white/90 p-6 shadow-xl shadow-stone-900/5 ring-1 ring-stone-200 backdrop-blur sm:p-8">
                {{ $slot }}
            </div>

            <p class="mt-6 pb-10 text-xs text-stone-600">
                <a href="{{ url('/') }}" class="underline hover:text-stone-900">Kembali ke beranda</a>
            </p>
        </div>
    </div>
    @livewireScripts
</body>
</html>
