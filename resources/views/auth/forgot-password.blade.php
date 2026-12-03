<x-guest-layout title="Lupa password">
    <h1 class="text-xl font-bold">Lupa password</h1>
    <p class="mt-1 text-sm text-stone-600">Masukkan email akunmu, kami kirim link untuk membuat password baru.</p>

    @if (session('status'))
        <p class="mt-3 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4" novalidate>
        @csrf
        <x-input name="email" type="email" label="Email" required autofocus />
        <x-button class="w-full">Kirim link reset</x-button>
    </form>
</x-guest-layout>
