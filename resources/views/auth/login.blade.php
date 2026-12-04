<x-guest-layout title="Masuk">
    <h1 class="text-xl font-bold">Masuk ke JastipKu</h1>

    @if (session('status'))
        <p class="mt-3 rounded-lg bg-ocean-50 p-3 text-sm text-ocean-700">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4" novalidate>
        @csrf
        <x-input name="email" type="email" label="Email" required autofocus autocomplete="username" />
        <x-input name="password" type="password" label="Password" required autocomplete="current-password" />

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-ink-700">
                <input id="remember_me" type="checkbox" name="remember" class="size-4 rounded border-ink-300 text-ocean-700 focus:ring-ocean-700">
                Ingat saya
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-ocean-700 hover:text-ocean-800">Lupa password?</a>
            @endif
        </div>

        <x-button class="w-full">Masuk</x-button>
    </form>

    <p class="mt-5 text-center text-sm text-ink-600">
        Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-ocean-700 hover:text-ocean-800">Daftar gratis</a>
    </p>
</x-guest-layout>
