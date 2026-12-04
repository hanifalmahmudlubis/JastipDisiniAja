<x-app-layout title="Jadi jastiper">
    <div class="mx-auto max-w-2xl space-y-6">
        <header>
            <h1 class="text-xl font-bold md:text-2xl">Jadi jastiper di JastipKu</h1>
            <p class="mt-1 text-sm text-ink-600">Umumkan perjalananmu, terima titipan, dan dapatkan fee jastip. Admin memverifikasi setiap penjual agar pembeli merasa aman.</p>
        </header>

        @if (session('status'))
            <p class="rounded-lg border border-ocean-200 bg-ocean-50 p-4 text-sm text-ocean-900" role="status">{{ session('status') }}</p>
        @endif

        @if ($profile && $profile->verification_status !== \App\Enums\VerificationStatus::Rejected)
            <div class="rounded-xl bg-white p-5 border border-ink-200">
                <div class="flex items-center justify-between gap-3">
                    <p class="font-semibold">{{ $profile->shop_name }}</p>
                    <x-status-badge :status="$profile->verification_status" />
                </div>
                <p class="mt-2 text-sm text-ink-600">
                    Dikirim {{ \App\Support\Format::datetime($profile->submitted_at) }}. Kami kabari lewat notifikasi begitu admin selesai meninjau.
                </p>
            </div>
        @else
            @if ($profile?->verification_status === \App\Enums\VerificationStatus::Rejected)
                <div class="rounded-xl border border-bloom-700/20 bg-bloom-50 p-4 text-sm text-bloom-700" role="alert">
                    <p class="font-semibold">Pengajuan sebelumnya ditolak</p>
                    <p class="mt-1">Alasan: {{ $profile->rejection_reason }}. Perbaiki lalu kirim ulang di bawah.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('seller.apply.store') }}" enctype="multipart/form-data"
                class="space-y-5 rounded-xl bg-white p-5 border border-ink-200" novalidate>
                @csrf
                <fieldset class="space-y-4">
                    <legend class="text-base font-semibold">Toko</legend>
                    <x-input name="shop_name" label="Nama toko" :value="$profile?->shop_name" required maxlength="80" placeholder="Jastip Rina Bandung" />
                    <x-select name="city_id" label="Kota domisili" :options="$cities" :value="$profile?->city_id" placeholder="Pilih kota" required />
                    <x-input name="phone" type="tel" label="No. HP (WhatsApp)" :value="$profile?->phone ?? auth()->user()->phone" inputmode="tel" required />
                    <x-textarea name="bio" label="Tentang kamu (opsional)" :value="$profile?->bio" rows="3" maxlength="500"
                        hint="Mis. rute rutin, pengalaman jastip, jam balas chat." />
                </fieldset>

                <fieldset class="space-y-4">
                    <legend class="text-base font-semibold">Rekening penerima transfer</legend>
                    <p class="text-xs text-ink-600">Pembeli mentransfer langsung ke rekening ini. Hanya ditampilkan ke pembeli yang sudah order.</p>
                    <x-input name="bank_name" label="Bank" :value="$profile?->bank_name" required placeholder="BCA, BRI, Mandiri…" />
                    <x-input name="bank_account_no" label="Nomor rekening" :value="$profile?->bank_account_no" inputmode="numeric" required />
                    <x-input name="bank_account_name" label="Nama pemilik rekening" :value="$profile?->bank_account_name" required hint="Sebaiknya sama dengan nama di akunmu." />
                </fieldset>

                <fieldset class="space-y-4">
                    <legend class="text-base font-semibold">Verifikasi identitas</legend>
                    <x-file-upload name="selfie" label="Foto selfie (wajah terlihat jelas)" required />
                    <x-file-upload name="id_document" label="Foto KTP" accept="image/jpeg,image/png,image/webp,application/pdf"
                        hint="Boleh dikosongkan. Kalau diisi, hanya admin yang bisa melihat. Format JPG, PNG, WebP, atau PDF." />
                </fieldset>

                <label class="flex items-start gap-3 text-sm text-ink-700">
                    <input type="checkbox" name="agree" value="1" class="mt-0.5 size-4 rounded border-ink-300 text-ocean-700 focus:ring-ocean-700" @checked(old('agree'))>
                    <span>Saya setuju data identitas disimpan secara privat untuk verifikasi, sesuai <a href="#" class="font-medium text-ocean-700 underline">Kebijakan Privasi</a>.</span>
                </label>
                @error('agree') <p class="text-xs font-medium text-bloom-700">{{ $message }}</p> @enderror

                <x-button class="w-full sm:w-auto">Kirim pengajuan</x-button>
            </form>
        @endif
    </div>
</x-app-layout>
