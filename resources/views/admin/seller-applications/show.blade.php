<x-layouts.admin title="Tinjau pengajuan">
    <a href="{{ route('admin.seller-applications.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700">
        <x-icon name="arrow-left" class="size-4" /> Kembali ke antrean
    </a>

    <div class="flex flex-wrap items-center gap-3">
        <h1 class="text-xl font-bold md:text-2xl">{{ $profile->shop_name }}</h1>
        <x-status-badge :status="$profile->verification_status" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="space-y-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-semibold">Data pemohon</h2>
            <dl class="grid grid-cols-[9rem_1fr] gap-y-2 text-sm">
                <dt class="text-stone-600">Nama akun</dt><dd>{{ $profile->user->name }}</dd>
                <dt class="text-stone-600">Email</dt><dd>{{ $profile->user->email }}</dd>
                <dt class="text-stone-600">No. HP</dt><dd>{{ $profile->phone }}</dd>
                <dt class="text-stone-600">Kota</dt><dd>{{ $profile->city?->name ?? '-' }}</dd>
                <dt class="text-stone-600">Rekening</dt><dd>{{ $profile->bank_name }} {{ $profile->bank_account_no }} a.n. {{ $profile->bank_account_name }}</dd>
                <dt class="text-stone-600">Bio</dt><dd>{{ $profile->bio ?: '-' }}</dd>
            </dl>
            <p class="text-xs text-stone-600">Periksa nama rekening cocok dengan nama di selfie/KTP.</p>
        </section>

        <section class="space-y-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-semibold">Dokumen (privat)</h2>
            <div class="grid grid-cols-2 gap-3">
                <figure>
                    <img src="{{ route('files.seller-document', [$profile, 'selfie']) }}" alt="Selfie {{ $profile->shop_name }}" class="aspect-[3/4] w-full rounded-lg object-cover ring-1 ring-stone-200">
                    <figcaption class="mt-1 text-xs text-stone-600">Selfie</figcaption>
                </figure>
                @if ($profile->id_document_path)
                    <figure>
                        <a href="{{ route('files.seller-document', [$profile, 'id_document']) }}" target="_blank" rel="noopener"
                            class="grid aspect-[3/4] place-items-center rounded-lg bg-stone-100 text-sm font-medium text-teal-700 ring-1 ring-stone-200">Buka KTP</a>
                        <figcaption class="mt-1 text-xs text-stone-600">KTP</figcaption>
                    </figure>
                @else
                    <p class="text-sm text-stone-600">KTP tidak dilampirkan.</p>
                @endif
            </div>
        </section>
    </div>

    @if ($profile->verification_status === \App\Enums\VerificationStatus::Pending)
        <div class="flex flex-col gap-2 sm:flex-row">
            <form method="POST" action="{{ route('admin.seller-applications.approve', $profile) }}">
                @csrf
                <x-button>Setujui penjual</x-button>
            </form>
            <x-button type="button" variant="danger" x-data x-on:click="$dispatch('open-modal', 'tolak-penjual')">Tolak</x-button>
        </div>

        <x-confirm-modal name="tolak-penjual" title="Tolak pengajuan?" danger confirm-label="Tolak pengajuan"
            :action="route('admin.seller-applications.reject', $profile)" reason-label="Alasan (dikirim ke pemohon)">
            Pemohon bisa memperbaiki dan mengajukan ulang.
        </x-confirm-modal>
    @endif
</x-layouts.admin>
