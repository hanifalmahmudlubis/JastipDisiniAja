@php($self = $user->is(auth()->user()))
<x-layouts.admin :title="$user->name">
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700 hover:text-teal-800">← Semua user</a>

    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-teal-700 via-cyan-700 to-violet-700 p-6 text-white shadow-lg animate-fade-up">
        <span aria-hidden="true" class="blob -right-10 -top-10 size-40 bg-fuchsia-400 opacity-40"></span>
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold">{{ $user->name }}</h1>
                <p class="text-white/90">{{ $user->email }}</p>
                <p class="mt-1 text-sm text-white/90">{{ $user->role->label() }} · bergabung {{ \App\Support\Format::date($user->created_at) }}@if ($user->city) · {{ $user->city->name }}@endif</p>
            </div>
            <x-status-badge :status="$user->status" class="bg-white text-stone-900" />
        </div>
        @if ($user->status !== \App\Enums\UserStatus::Active)
            <p class="relative mt-3 rounded-xl bg-white/15 p-3 text-sm">
                Alasan: {{ $user->suspension_reason ?? '-' }}
                @if ($user->suspended_until) · sampai {{ \App\Support\Format::datetime($user->suspended_until) }} @endif
            </p>
        @endif
        <dl class="relative mt-5 grid grid-cols-3 gap-3 text-center">
            @foreach (['Pesanan (beli)' => $user->orders_count, 'Pesanan (jual)' => $user->seller_orders_count, 'Trip' => $user->trips_count] as $label => $value)
                <div class="rounded-xl bg-white/15 p-3 backdrop-blur"><dt class="text-xs text-white/90">{{ $label }}</dt><dd class="text-xl font-bold">{{ $value }}</dd></div>
            @endforeach
        </dl>
    </section>

    @if ($self)
        <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-700 ring-1 ring-amber-700/20">Ini akunmu sendiri. Aksi admin tidak tersedia untuk akun sendiri.</p>
    @else
        <section class="grid gap-4 md:grid-cols-2">
            <div class="space-y-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="font-bold">Status akun</h2>
                <div class="flex flex-wrap gap-2">
                    @if ($user->status === \App\Enums\UserStatus::Active)
                        <x-button type="button" variant="secondary" size="sm" x-on:click="$dispatch('open-modal', 'suspend-user')">Tangguhkan</x-button>
                        <x-button type="button" variant="danger" size="sm" x-on:click="$dispatch('open-modal', 'ban-user')">Blokir permanen</x-button>
                    @else
                        <form method="POST" action="{{ route('admin.users.activate', $user) }}">@csrf<x-button size="sm">Aktifkan lagi</x-button></form>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2 border-t border-stone-100 pt-3">
                    <form method="POST" action="{{ route('admin.users.force-logout', $user) }}">@csrf<x-button variant="ghost" size="sm">Paksa logout</x-button></form>
                    <form method="POST" action="{{ route('admin.users.reset-password', $user) }}">@csrf<x-button variant="ghost" size="sm">Kirim tautan reset password</x-button></form>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.users.role', $user) }}" class="space-y-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                @csrf
                <h2 class="font-bold">Ubah role</h2>
                <x-select name="role" label="Role" :value="$user->role"
                    :options="collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" />
                <p class="text-xs text-stone-600">Role penjual hanya bisa untuk pengajuan yang sudah disetujui. Sesi user diakhiri setelah role berubah.</p>
                <x-button size="sm">Simpan role</x-button>
            </form>
        </section>

        <x-confirm-modal name="suspend-user" title="Tangguhkan {{ $user->name }}?" confirm-label="Tangguhkan" danger
            :action="route('admin.users.suspend', $user)" reason-label="Alasan (ditampilkan ke user)">
            User tidak bisa masuk sampai tanggal yang dipilih dan sesinya langsung diakhiri.
            <x-slot:fields>
                <x-input name="until" type="datetime-local" label="Sampai (WIB)" required :value="now('Asia/Jakarta')->addDays(7)->format('Y-m-d\TH:i')" />
            </x-slot:fields>
        </x-confirm-modal>
        <x-confirm-modal name="ban-user" title="Blokir {{ $user->name }} permanen?" confirm-label="Blokir permanen" danger
            :action="route('admin.users.ban', $user)" reason-label="Alasan (ditampilkan ke user)">
            Akun tidak bisa dipakai lagi sampai admin mengaktifkannya kembali.
        </x-confirm-modal>
    @endif

    @if ($user->sellerProfile)
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-bold">Profil penjual</h2>
            <p class="mt-1 text-sm">{{ $user->sellerProfile->shop_name }} · <x-status-badge :status="$user->sellerProfile->verification_status" /></p>
            <p class="mt-1 text-sm text-stone-600">Rating {{ number_format((float) $user->sellerProfile->rating_avg, 1) }} dari {{ $user->sellerProfile->rating_count }} ulasan</p>
        </section>
    @endif

    <section class="grid gap-4 md:grid-cols-2">
        @foreach (['Pesanan terakhir sebagai pembeli' => $buyerOrders, 'Pesanan terakhir sebagai penjual' => $sellerOrders] as $title => $orders)
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="font-bold">{{ $title }}</h2>
                @forelse ($orders as $order)
                    <a href="{{ route('admin.orders.show', $order) }}" class="mt-2 flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-stone-50">
                        <span class="font-mono">{{ $order->code }}</span>
                        <x-status-badge :status="$order->status" />
                        <span>@rupiah($order->grand_total)</span>
                    </a>
                @empty
                    <p class="mt-2 text-sm text-stone-600">Belum ada.</p>
                @endforelse
            </div>
        @endforeach
    </section>

    <section class="grid gap-4 md:grid-cols-2">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-bold">10 login terakhir</h2>
            <ul class="mt-2 divide-y divide-stone-100 text-sm">
                @forelse ($logins as $login)
                    <li class="flex items-center justify-between gap-2 py-1.5">
                        <span>{{ \App\Support\Format::datetime($login->created_at) }}</span>
                        <span class="font-mono text-xs">{{ $login->ip }}</span>
                        <span class="font-semibold {{ $login->success ? 'text-green-700' : 'text-red-700' }}">{{ $login->success ? 'Berhasil' : 'Gagal' }}</span>
                    </li>
                @empty
                    <li class="py-1.5 text-stone-600">Belum ada catatan login.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-bold">Riwayat aksi admin</h2>
            <ul class="mt-2 divide-y divide-stone-100 text-sm">
                @forelse ($audits as $audit)
                    <li class="py-1.5">
                        <span class="font-semibold">{{ $audit->action }}</span> oleh {{ $audit->actor?->name ?? 'sistem' }}
                        <span class="block text-xs text-stone-600">{{ \App\Support\Format::datetime($audit->created_at) }}</span>
                    </li>
                @empty
                    <li class="py-1.5 text-stone-600">Belum ada.</li>
                @endforelse
            </ul>
        </div>
    </section>
</x-layouts.admin>
