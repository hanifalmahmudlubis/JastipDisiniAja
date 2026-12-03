<x-guest-layout title="Buat password baru">
    <h1 class="text-xl font-bold">Buat password baru</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-5 space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" type="email" label="Email" :value="$request->email" required autocomplete="username" />
        <x-input name="password" type="password" label="Password baru" required autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" label="Ulangi password baru" required autocomplete="new-password" />
        <x-button class="w-full">Simpan password</x-button>
    </form>
</x-guest-layout>
