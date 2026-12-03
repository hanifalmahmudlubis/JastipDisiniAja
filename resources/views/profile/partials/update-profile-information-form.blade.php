<header>
    <h2 class="text-lg font-semibold">Informasi profil</h2>
    <p class="mt-1 text-sm text-stone-600">Nama dan no. HP terlihat oleh pihak yang bertransaksi denganmu.</p>
</header>

<form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4" novalidate>
    @csrf
    @method('patch')

    <x-input name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />
    <x-input name="email" type="email" label="Email" :value="$user->email" required autocomplete="username" />
    <x-input name="phone" type="tel" label="No. HP (WhatsApp)" :value="$user->phone" inputmode="tel" autocomplete="tel" />

    <div class="flex items-center gap-4">
        <x-button>Simpan perubahan</x-button>
        @if (session('status') === 'profile-updated')
            <p x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)" class="text-sm font-medium text-green-700">Tersimpan.</p>
        @endif
    </div>
</form>
