<x-layouts.admin title="Users">
    <header>
        <h1 class="text-xl font-bold md:text-2xl">Users</h1>
        <p class="text-sm text-stone-600">{{ number_format($users->total(), 0, ',', '.') }} akun ditemukan.</p>
    </header>

    <form method="GET" class="grid gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 md:grid-cols-[1fr_180px_180px_auto] md:items-end">
        <x-input name="q" label="Cari nama / email" :value="$filters['q'] ?? ''" placeholder="mis. hanif@" />
        <x-select name="role" label="Role" placeholder="Semua role" :value="$filters['role'] ?? ''"
            :options="collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" />
        <x-select name="status" label="Status" placeholder="Semua status" :value="$filters['status'] ?? ''"
            :options="collect(\App\Enums\UserStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
        <x-button>Terapkan</x-button>
    </form>

    @if ($users->isEmpty())
        <x-empty-state icon="users" title="Tidak ada user" description="Coba ubah kata kunci atau filter." />
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <table class="min-w-full text-sm">
                <thead class="border-b border-stone-200 text-left text-xs text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Nama</th>
                        <th class="px-4 py-3 font-semibold">Role</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Bergabung</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="stagger divide-y divide-stone-100">
                    @foreach ($users as $user)
                        <tr class="transition-colors hover:bg-teal-50/40">
                            <td class="px-4 py-3">
                                <span class="font-medium">{{ $user->name }}</span>
                                <span class="block text-xs text-stone-600">{{ $user->email }}</span>
                                @if ($user->sellerProfile)
                                    <span class="block text-xs text-violet-700">Toko: {{ $user->sellerProfile->shop_name }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $user->role->label() }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$user->status" /></td>
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Support\Format::date($user->created_at) }}</td>
                            <td class="px-4 py-3 text-right"><x-button :href="route('admin.users.show', $user)" variant="secondary" size="sm">Detail</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    @endif
</x-layouts.admin>
