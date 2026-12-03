<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased">
    <div class="flex min-h-screen flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
        <a href="{{ url('/') }}"><x-logo class="text-xl" /></a>
        <p class="mt-2 max-w-xs text-center text-sm text-stone-600">Titip barang dari kota tujuan, pantau sampai di tanganmu.</p>

        @if (session('error'))
            <div class="mt-6 w-full max-w-md rounded-xl border border-red-700/20 bg-red-50 p-4 text-sm text-red-700" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <div class="mt-6 w-full max-w-md rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
            {{ $slot }}
        </div>

        <p class="mt-6 pb-10 text-xs text-stone-600">
            <a href="{{ url('/') }}" class="underline hover:text-stone-900">Kembali ke beranda</a>
        </p>
    </div>
    @livewireScripts
</body>
</html>
