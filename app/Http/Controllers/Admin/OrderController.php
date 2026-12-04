<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AuditLogger;
use App\Services\FulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pesanan dari sisi admin: cari, lihat lengkap (riwayat, pembayaran, struk), reset kode ambil terkunci.
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'code' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        return view('admin.orders.index', [
            'orders' => Order::query()->with(['buyer:id,name', 'seller:id,name'])
                ->when($filters['code'] ?? null, fn ($q, $c) => $q->where('code', 'like', '%'.addcslashes(strtoupper($c), '%_\\').'%'))
                ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->latest('id')->paginate(25)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'buyer:id,name,email', 'seller:id,name,email', 'trip:id,title', 'items', 'pickupPoint.city',
            'payments.verifier:id,name', 'histories.actor:id,name', 'shipment', 'dispute',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'receiptCount' => $order->items->pluck('receipt_photo_path')->filter()->unique()->count(),
        ]);
    }

    /** Kode ambil terkunci setelah 5x salah → admin cek lalu buat kode baru (desain §5.8). */
    public function resetPickup(Request $request, Order $order, FulfillmentService $fulfillment, AuditLogger $audit): RedirectResponse
    {
        abort_unless($order->status === OrderStatus::ReadyForPickup && $order->shipment, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'alasan']);

        $old = ['pickup_code_attempts' => $order->shipment->pickup_code_attempts, 'locked' => (bool) $order->shipment->pickup_locked_at];
        $fulfillment->resetPickupCode($order);
        $audit->log('order.pickup_code_reset', $order, $old, ['reason' => $data['reason']]);

        return back()->with('success', 'Kode ambil baru dibuat. Pembeli melihat kode baru di halaman pesanannya.');
    }
}
