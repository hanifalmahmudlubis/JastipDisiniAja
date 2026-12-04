<x-layouts.admin title="Recovery Code 2FA">
    <header>
        <h1 class="text-xl font-bold md:text-2xl">Recovery code 2FA</h1>
        <p class="text-sm text-stone-600">Simpan di tempat aman (password manager). Setiap kode hanya bisa dipakai sekali saat HP authenticator tidak tersedia.</p>
    </header>

    <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 animate-fade-up">
        <ul class="stagger grid gap-2 sm:grid-cols-2">
            @foreach ($codes as $code)
                <li class="select-all rounded-lg bg-stone-100 px-3 py-2 text-center font-mono text-sm font-semibold tracking-wider">{{ $code }}</li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.2fa.regenerate') }}" class="mt-5">
            @csrf
            <x-button variant="secondary" size="sm">Buat kode baru</x-button>
        </form>
    </section>

    <x-button :href="route('admin.dashboard')">Lanjut ke dashboard</x-button>
</x-layouts.admin>
