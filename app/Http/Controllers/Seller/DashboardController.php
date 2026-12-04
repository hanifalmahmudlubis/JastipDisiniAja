<?php

namespace App\Http\Controllers\Seller;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard penjual (DESIGN.md §5.7): kartu ringkasan tindakan + trip aktif dengan progres kuota.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $counts = $user->sellerOrders()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $cards = [
            ['label' => 'Perlu verifikasi bayar', 'count' => (int) ($counts[OrderStatus::WaitingVerification->value] ?? 0), 'status' => OrderStatus::WaitingVerification, 'gradient' => 'from-sun-700 to-sun-800', 'icon' => 'receipt'],
            ['label' => 'Perlu dibeli', 'count' => (int) ($counts[OrderStatus::Paid->value] ?? 0), 'status' => OrderStatus::Paid, 'gradient' => 'from-ocean-700 to-ocean-800', 'icon' => 'shopping-bag'],
            ['label' => 'Siap diambil', 'count' => (int) ($counts[OrderStatus::ReadyForPickup->value] ?? 0), 'status' => OrderStatus::ReadyForPickup, 'gradient' => 'from-bloom-700 to-bloom-700', 'icon' => 'building-storefront'],
            ['label' => 'Perlu dikirim', 'count' => (int) ($counts[OrderStatus::Purchased->value] ?? 0), 'status' => OrderStatus::Purchased, 'gradient' => 'from-ocean-700 to-ocean-700', 'icon' => 'truck'],
        ];

        $activeTrips = $user->trips()
            ->whereIn('status', [TripStatus::Open, TripStatus::Closed, TripStatus::Shopping, TripStatus::Delivering])
            ->with(['destinationCity:id,name'])
            ->withCount(['orders as active_orders_count' => fn ($q) => $q->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded])])
            ->withSum('products', 'quota')
            ->withSum('products', 'sold_count')
            ->orderBy('depart_date')
            ->get();

        // Pesanan yang menunggu tindakan penjual, paling lama di atas.
        $todo = $user->sellerOrders()
            ->whereIn('status', [OrderStatus::WaitingVerification, OrderStatus::Paid, OrderStatus::Purchased])
            ->with(['buyer:id,name', 'trip:id,title'])
            ->oldest('status_changed_at')->limit(8)->get();

        return view('seller.dashboard', [
            'todo' => $todo,
            'hasPickupPoints' => $user->pickupPoints()->exists(),
            'hasTrips' => $user->trips()->exists(),
            'hasPublished' => $user->trips()->whereNotNull('published_at')->exists(),
            'cards' => $cards,
            'activeTrips' => $activeTrips,
            'profile' => $user->sellerProfile,
        ]);
    }
}
