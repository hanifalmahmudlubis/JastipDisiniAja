<x-guest-layout title="Daftar">
    <h1 class="text-xl font-bold">Daftar akun</h1>
    <p class="mt-1 text-sm text-ink-600">Pilih mau pakai JastipKu untuk apa.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4" novalidate>
        @csrf
        <fieldset x-data="{ type: @js(old('account_type', request('as') === 'seller' ? 'seller' : 'buyer')) }">
            <legend class="mb-2 text-sm font-medium">Daftar sebagai</legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach (['buyer' => ['Pembeli', 'Titip barang dari kota lain'], 'seller' => ['Penjual (jastiper)', 'Buka jastip saat bepergian']] as $value => [$label, $hint])
                    <label class="cursor-pointer rounded-lg border p-3 text-sm transition-colors" :class="type === @js($value) ? 'border-ocean-700 bg-ocean-50' : 'border-ink-200 hover:border-ink-400'">
                        <input type="radio" name="account_type" value="{{ $value }}" x-model="type" class="sr-only">
                        <span class="block font-semibold">{{ $label }}</span>
                        <span class="block text-xs text-ink-600">{{ $hint }}</span>
                    </label>
                @endforeach
            </div>
            <p x-show="type === 'seller'" x-cloak class="mt-2 rounded-lg bg-sun-50 p-3 text-xs text-sun-900">
                Akun penjual wajib disetujui admin. Setelah daftar kamu mengisi data toko &amp; selfie, lalu menunggu verifikasi (biasanya 1×24 jam).
            </p>
        </fieldset>
        <x-input name="name" label="Nama lengkap" required autofocus autocomplete="name" />
        <x-input name="email" type="email" label="Email" required autocomplete="username" />
        <x-input name="phone" type="tel" label="No. HP (WhatsApp)" required autocomplete="tel" inputmode="tel"
            placeholder="081234567890" hint="Hanya ditampilkan ke pihak yang bertransaksi denganmu." />
        <x-input name="password" type="password" label="Password" required autocomplete="new-password" hint="Minimal 8 karakter." />
        <x-input name="password_confirmation" type="password" label="Ulangi password" required autocomplete="new-password" />

        <p class="text-xs text-ink-600">Dengan mendaftar kamu menyetujui <a href="{{ route('legal.terms') }}" target="_blank" class="font-semibold text-ocean-700 underline">Syarat &amp; Ketentuan</a> dan <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-ocean-700 underline">Kebijakan Privasi</a>.</p>
        <x-button class="w-full">Daftar</x-button>
    </form>

    <p class="mt-5 text-center text-sm text-ink-600">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-ocean-700 hover:text-ocean-800">Masuk</a>
    </p>
</x-guest-layout>
