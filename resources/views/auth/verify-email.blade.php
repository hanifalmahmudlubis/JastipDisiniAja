<x-guest-layout title="Verifikasi email">
    <h1 class="text-xl font-bold">Cek email kamu</h1>
    <p class="mt-1 text-sm text-stone-600">Klik link verifikasi yang kami kirim. Belum masuk? Kirim ulang di bawah.</p>

    @if (session('status') == 'verification-link-sent')
        <p class="mt-3 rounded-lg bg-green-50 p-3 text-sm text-green-700">Link verifikasi baru sudah dikirim.</p>
    @endif

    <div class="mt-5 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button>Kirim ulang link</x-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="ghost">Keluar</x-button>
        </form>
    </div>
</x-guest-layout>
