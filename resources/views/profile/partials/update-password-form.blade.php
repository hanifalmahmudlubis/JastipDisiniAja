<header>
    <h2 class="text-lg font-semibold">Ganti password</h2>
    <p class="mt-1 text-sm text-stone-600">Pakai password panjang yang tidak kamu pakai di tempat lain.</p>
</header>

<form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-4" novalidate>
    @csrf
    @method('put')

    <x-input name="current_password" id="update_password_current_password" type="password" label="Password saat ini"
        :error="$errors->updatePassword->first('current_password')" autocomplete="current-password" />
    <x-input name="password" id="update_password_password" type="password" label="Password baru"
        :error="$errors->updatePassword->first('password')" autocomplete="new-password" />
    <x-input name="password_confirmation" id="update_password_password_confirmation" type="password" label="Ulangi password baru"
        :error="$errors->updatePassword->first('password_confirmation')" autocomplete="new-password" />

    <div class="flex items-center gap-4">
        <x-button>Simpan password</x-button>
        @if (session('status') === 'password-updated')
            <p x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)" class="text-sm font-medium text-green-700">Password diganti.</p>
        @endif
    </div>
</form>
