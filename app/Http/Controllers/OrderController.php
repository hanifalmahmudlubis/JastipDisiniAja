<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Services\FulfillmentService;
use App\Services\OrderStatusService;
use App\Services\PaymentProofService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pesanan milik pembeli (PRD §8 Pembeli). Order orang lain → 404 (tidak membocorkan keberadaan).
 */
class OrderController extends Controller
{
    private const TABS = [
        'aktif' => 'Berjalan',
        'bayar' => 'Perlu bayar',
        'selesai' => 'Selesai',
        'batal' => 'Batal/refund',
    ];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'aktif';
        $statuses = match ($tab) {
            'bayar' => [OrderStatus::PendingPayment, OrderStatus::PriceAdjustment],
            'selesai' => [OrderStatus::Delivered, OrderStatus::Completed],
            'batal' => [OrderStatus::Cancelled, OrderStatus::Refunded, OrderStatus::RefundRequested],
            default => [OrderStatus::WaitingVerification, OrderStatus::Paid, OrderStatus::Purchased, OrderStatus::ReadyForPickup, OrderStatus::Shipped, OrderStatus::Disputed, OrderStatus::PendingPayment, OrderStatus::PriceAdjustment],
        };

        return view('orders.index', [
            'orders' => $request->user()->orders()
                ->whereIn('status', $statuses)
                ->with(['trip.originCity:id,name', 'trip.destinationCity:id,name', 'seller.sellerProfile', 'items'])
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'tab' => $tab,
            'tabs' => self::TABS,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($request->user()->can('view', $order) && $order->buyer_id === $request->user()->id, 404);

        $order->load(['items', 'trip.originCity', 'trip.destinationCity', 'seller.sellerProfile', 'pickupPoint.city', 'payments', 'histories.actor', 'shipment', 'review', 'dispute']);

        return view('orders.show', [
            'order' => $order,
            'maxKb' => Setting::int('upload_max_kb', 2048),
            // Kode ambil hanya untuk pembeli pemilik order (PRD §5.7a).
            'pickupCode' => $order->status === OrderStatus::ReadyForPickup ? app(FulfillmentService::class)->pickupCodeFor($order) : null,
        ]);
    }

    public function uploadProof(Request $request, Order $order, PaymentProofService $proofs): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
        Gate::authorize('uploadProof', $order);

        $maxKb = Setting::int('upload_max_kb', 2048);
        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', "max:{$maxKb}"],
        ], ['proof.mimes' => 'Bukti harus berupa foto (JPG/PNG) atau PDF.'], ['proof' => 'bukti transfer']);

        $proofs->upload($order, $request->user(), $data['proof']);

        return redirect()->route('orders.show', $order)->with('success', 'Bukti transfer terkirim. Penjual akan memverifikasi.');
    }

    public function cancel(Request $request, Order $order, OrderStatusService $status): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
        Gate::authorize('cancel', $order);

        $status->transition($order, OrderStatus::Cancelled, $request->user(), 'Dibatalkan pembeli');

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan dibatalkan.');
    }
}
