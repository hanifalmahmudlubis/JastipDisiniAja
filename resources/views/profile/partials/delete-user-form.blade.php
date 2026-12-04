<header>
    <h2 class="text-lg font-semibold">Hapus akun</h2>
    <p class="mt-1 text-sm text-stone-600">
        Akunmu dinonaktifkan dan data pribadimu dihapus. Riwayat order dan ulasan tetap disimpan tanpa identitasmu.
    </p>
</header>

<div x-data="{ open: @js($errors->userDeletion->isNotEmpty()) }" class="mt-5">
    <x-button type="button" variant="danger" x-on:click="open = true">Hapus akun</x-button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
        role="dialog" aria-modal="true" aria-labelledby="hapus-akun-title" x-on:keydown.escape.window="open = false">
        <div class="fixed inset-0 bg-stone-900/50" x-on:click="open = false"></div>
        <form method="post" action="{{ route('profile.destroy') }}" x-trap.noscroll="open"
            class="relative w-full max-w-md space-y-4 rounded-xl bg-white p-5 shadow-xl">
            @csrf
            @method('delete')
            <h2 id="hapus-akun-title" class="text-lg font-semibold">Yakin hapus akun?</h2>
            <p class="text-sm text-stone-600">Tindakan ini tidak bisa dibatalkan. Nama, email, no. HP, alamat, dan dokumenmu dihapus; riwayat pesanan &amp; ulasan tetap tersimpan tanpa identitasmu. Akun dengan pesanan yang masih berjalan belum bisa dihapus. Masukkan password untuk melanjutkan.</p>
            <x-input name="password" id="delete_password" type="password" label="Password"
                :error="$errors->userDeletion->first('password')" />
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button type="button" variant="ghost" x-on:click="open = false">Batal</x-button>
                <x-button variant="danger">Ya, hapus akun</x-button>
            </div>
        </form>
    </div>
</div>
