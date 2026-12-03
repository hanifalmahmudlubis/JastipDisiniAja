<x-guest-layout title="Konfirmasi password">
    <h1 class="text-xl font-bold">Konfirmasi password</h1>
    <p class="mt-1 text-sm text-stone-600">Ini area yang aman. Masukkan password kamu untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-5 space-y-4" novalidate>
        @csrf
        <x-input name="password" type="password" label="Password" required autocomplete="current-password" />
        <x-button class="w-full">Konfirmasi</x-button>
    </form>
</x-guest-layout>
