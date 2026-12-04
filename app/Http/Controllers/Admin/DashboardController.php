<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\Trip;
use App\Models\User;
use App\Support\WeeklyBuckets;
use Illuminate\View\View;

/**
 * Dashboard admin (PRD §5.12): angka utama, order per status, grafik order mingguan.
 */
class DashboardController extends Controller
{
    private const WEEKS = 8;

    public function __invoke(): View
    {
        $byStatus = Order::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'User', 'value' => User::query()->count(), 'icon' => 'users', 'route' => 'admin.users.index'],
                ['label' => 'Penjual aktif', 'value' => User::query()->where('role', UserRole::Seller)->whereHas('sellerProfile', fn ($q) => $q->where('verification_status', VerificationStatus::Approved))->count(), 'icon' => 'shield-check', 'route' => 'admin.users.index'],
                ['label' => 'Trip open', 'value' => Trip::query()->where('status', TripStatus::Open)->count(), 'icon' => 'map-pin', 'route' => 'admin.moderation.index'],
                ['label' => 'Menunggu verifikasi', 'value' => SellerProfile::query()->where('verification_status', VerificationStatus::Pending)->count(), 'icon' => 'clock', 'route' => 'admin.seller-applications.index'],
                ['label' => 'Laporan terbuka', 'value' => Report::query()->whereIn('status', [ReportStatus::Open, ReportStatus::Reviewing])->count(), 'icon' => 'flag', 'route' => 'admin.reports.index'],
                ['label' => 'Dispute terbuka', 'value' => Dispute::query()->where('status', '!=', DisputeStatus::Decided)->count(), 'icon' => 'exclamation-triangle', 'route' => 'admin.disputes.index'],
                ['label' => 'Produk tertahan', 'value' => Product::query()->where('status', ProductStatus::Held)->count(), 'icon' => 'exclamation-triangle', 'route' => 'admin.moderation.index'],
            ],
            'byStatus' => collect(OrderStatus::cases())->map(fn ($s) => ['status' => $s, 'total' => (int) ($byStatus[$s->value] ?? 0)]),
            'weekly' => $this->weekly(),
        ]);
    }

    /** Jumlah order per minggu (Senin–Minggu, WIB) untuk 8 minggu terakhir, termasuk minggu kosong. */
    private function weekly(): array
    {
        $rows = Order::query()->where('created_at', '>=', WeeklyBuckets::start(self::WEEKS)->utc())
            ->pluck('created_at')->map(fn ($at) => [$at, 1]);

        return WeeklyBuckets::sum($rows, self::WEEKS);
    }
}
