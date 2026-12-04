<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Hapus akun atas permintaan user (UU PDP, desain §5.10): data pribadi dianonimkan,
 * order/ulasan/chat tetap ada demi integritas transaksi. Ditolak bila masih ada order berjalan.
 */
class AccountDeletionService
{
    /** Order yang sudah berakhir — sisanya dianggap masih berjalan. */
    private const FINAL = [OrderStatus::Completed, OrderStatus::Cancelled, OrderStatus::Refunded];

    public function __construct(private AuditLogger $audit) {}

    public function activeOrderCount(User $user): int
    {
        return Order::query()
            ->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->whereNotIn('status', array_map(fn ($s) => $s->value, self::FINAL))
            ->count();
    }

    public function delete(User $user): void
    {
        if ($user->isAdmin()) {
            throw new DomainRuleException('Akun admin tidak bisa dihapus dari halaman profil.');
        }
        if ($count = $this->activeOrderCount($user)) {
            throw new DomainRuleException("Masih ada {$count} pesanan yang berjalan. Selesaikan dulu sebelum menghapus akun.");
        }

        $files = [];

        DB::transaction(function () use ($user, &$files) {
            // Trip yang belum selesai ditutup (tidak ada order berjalan, sudah dicek di atas).
            $user->trips()->whereIn('status', [TripStatus::Draft, TripStatus::Open, TripStatus::Closed, TripStatus::Shopping, TripStatus::Delivering])
                ->update(['status' => TripStatus::Cancelled->value]);

            if ($profile = $user->sellerProfile) {
                $files = array_filter([$profile->id_document_path, $profile->selfie_path]);
                $profile->forceFill([
                    'shop_name' => 'Toko dihapus', 'bio' => null, 'phone' => '-',
                    'bank_name' => '-', 'bank_account_no' => '-', 'bank_account_name' => '-',
                    'id_document_path' => null, 'selfie_path' => null, 'is_trusted' => false,
                ])->save();
            }
            if ($user->avatar_path) {
                $files[] = $user->avatar_path;
            }

            $user->addresses()->delete();
            $user->cartItems()->delete();
            $user->following()->detach();
            $user->followers()->detach();
            $user->subscribedCities()->detach();
            $user->bookmarkedTrips()->detach();
            $user->notifications()->delete();

            $user->forceFill([
                'name' => 'Pengguna dihapus',
                'email' => 'deleted-'.$user->id.'-'.Str::lower(Str::random(8)).'@deleted.invalid',
                'phone' => null,
                'bio' => null,
                'city_id' => null,
                'avatar_path' => null,
                'password' => Hash::make(Str::random(64)),
                'remember_token' => Str::random(60),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'anonymized_at' => now(),
                'force_logout_at' => now(),
            ])->save();

            $this->audit->log('user.self_deleted', $user, [], [], $user);
            $user->delete(); // soft delete: baris tetap untuk relasi order/ulasan
        });

        // File dihapus setelah commit supaya tidak hilang bila transaksi gagal.
        foreach ($files as $path) {
            Storage::disk('local')->delete($path);
            Storage::disk('public')->delete($path);
        }
    }
}
