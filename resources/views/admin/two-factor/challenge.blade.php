<x-guest-layout title="Verifikasi 2FA">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') || old('recovery_code') ? 'true' : 'false' }} }">
        <h1 class="text-xl font-bold">Verifikasi 2 langkah</h1>
        <p class="mt-2 text-sm text-stone-600" x-show="! recovery">Buka aplikasi authenticator dan masukkan kode 6 digit untuk JastipKu.</p>
        <p class="mt-2 text-sm text-stone-600" x-show="recovery" x-cloak>Masukkan salah satu recovery code yang kamu simpan. Kode itu hanya bisa dipakai sekali.</p>

        <form method="POST" action="{{ route('admin.2fa.verify') }}" class="mt-5 space-y-4" novalidate>
            @csrf
            <div x-show="! recovery">
                <x-input name="code" label="Kode 6 digit" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus x-bind:disabled="recovery" />
            </div>
            <div x-show="recovery" x-cloak>
                <x-input name="recovery_code" label="Recovery code" autocomplete="off" x-bind:disabled="! recovery" />
            </div>
            <x-button class="w-full">Verifikasi</x-button>
        </form>

        <button type="button" x-on:click="recovery = ! recovery" class="mt-4 w-full text-center text-sm font-medium text-teal-700 hover:text-teal-800">
            <span x-show="! recovery">Pakai recovery code</span>
            <span x-show="recovery" x-cloak>Pakai kode authenticator</span>
        </button>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button class="text-sm font-medium text-stone-600 underline hover:text-stone-900">Keluar</button>
    </form>
</x-guest-layout>
