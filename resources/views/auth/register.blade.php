<x-guest-layout title="Daftar">
    <h1 class="text-xl font-bold">Daftar akun</h1>
    <p class="mt-1 text-sm text-stone-600">Satu akun untuk menitip barang. Mau jadi jastiper? Ajukan setelah daftar.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4" novalidate>
        @csrf
        <x-input name="name" label="Nama lengkap" required autofocus autocomplete="name" />
        <x-input name="email" type="email" label="Email" required autocomplete="username" />
        <x-input name="phone" type="tel" label="No. HP (WhatsApp)" required autocomplete="tel" inputmode="tel"
            placeholder="081234567890" hint="Hanya ditampilkan ke pihak yang bertransaksi denganmu." />
        <x-input name="password" type="password" label="Password" required autocomplete="new-password" hint="Minimal 8 karakter." />
        <x-input name="password_confirmation" type="password" label="Ulangi password" required autocomplete="new-password" />

        <p class="text-xs text-stone-600">Dengan mendaftar kamu menyetujui <a href="{{ route('legal.terms') }}" target="_blank" class="font-semibold text-teal-700 underline">Syarat &amp; Ketentuan</a> dan <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-teal-700 underline">Kebijakan Privasi</a>.</p>
        <x-button class="w-full">Daftar</x-button>
    </form>

    <p class="mt-5 text-center text-sm text-stone-600">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-teal-700 hover:text-teal-800">Masuk</a>
    </p>
</x-guest-layout>
