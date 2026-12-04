<?php

namespace App\Http\Controllers\Seller;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\BuyerRatingService;
use App\Services\OrderStatusService;
use App\Services\PaymentProofService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pesanan masuk penjual (PRD §8 Penjual). Order trip penjual lain → 404.
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));

        $orders = $request->user()->sellerOrders()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('code', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%'))
            ->with(['buyer:id,name', 'trip:id,title', 'items'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = $request->user()->sellerOrders()
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('seller.orders.index', compact('orders', 'status', 'search', 'counts'));
    }

    public function show(Request $request, Order $order): View
    {
        $this->ensureOwn($request, $order);

        $ratings = app(BuyerRatingService::class);

        return view('seller.orders.show', [
            'order' => $order->load(['items', 'buyer', 'trip', 'pickupPoint.city', 'payments', 'histories.actor', 'shipment']),
            'buyerRating' => $ratings->summary($order->buyer_id),
            'canRateBuyer' => $ratings->canRate($order),
        ]);
    }

    public function acceptPayment(Request $request, Order $order, PaymentProofService $proofs): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $proofs->accept($order, $request->user());

        return back()->with('success', 'Pembayaran diterima. Saatnya belanja!');
    }

    public function rejectPayment(Request $request, Order $order, PaymentProofService $proofs): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $proofs->reject($order, $request->user(), $data['reason']);

        return back()->with('success', 'Bukti ditolak. Pembeli diminta mengunggah ulang.');
    }

    /** Barang tidak bisa dibelikan sebelum belanja → ajukan refund (paid → refund_requested). */
    public function requestRefund(Request $request, Order $order, OrderStatusService $status): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $status->transition($order, OrderStatus::RefundRequested, $request->user(), $data['reason']);

        return back()->with('success', 'Pesanan masuk proses refund. Unggah bukti refund setelah transfer.');
    }

    private function ensureOwn(Request $request, Order $order): void
    {
        abort_unless($request->user()->can('manage', $order), 404);
    }
}
