<x-guest-layout title="Aktifkan 2FA Admin">
    <h1 class="text-xl font-bold">Aktifkan verifikasi 2 langkah</h1>
    <p class="mt-2 text-sm text-stone-600">Akun admin wajib memakai 2FA. Pindai QR di bawah dengan aplikasi authenticator (Google Authenticator, Aegis, 1Password, dll.), lalu masukkan kode 6 digit yang muncul.</p>

    <div class="mt-5 flex justify-center rounded-2xl bg-white p-4 ring-1 ring-stone-200 animate-scale-in">
        {{-- SVG QR dibuat server dari secret milik admin sendiri (bukan input pengguna lain). --}}
        <div class="size-48 [&_svg]:size-full" aria-label="QR code 2FA">{!! $qrSvg !!}</div>
    </div>
    <p class="mt-3 text-center text-xs text-stone-600">Tidak bisa memindai? Masukkan kunci ini manual:</p>
    <p class="mt-1 select-all break-all text-center font-mono text-sm font-semibold tracking-wider text-stone-900">{{ $secret }}</p>

    <form method="POST" action="{{ route('admin.2fa.confirm') }}" class="mt-6 space-y-4" novalidate>
        @csrf
        <x-input name="code" label="Kode 6 digit" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus />
        <x-button class="w-full">Aktifkan 2FA</x-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button class="text-sm font-medium text-stone-600 underline hover:text-stone-900">Keluar</button>
    </form>
</x-guest-layout>
