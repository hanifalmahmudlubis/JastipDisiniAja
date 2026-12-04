<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\FulfillmentService;
use App\Services\PurchaseService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Aksi pembeli pada pesanannya: tagihan tambahan, konfirmasi terima, refund, komplain.
 * Pesanan orang lain → 404.
 */
class BuyerFulfillmentController extends Controller
{
    public function payAdjustment(Request $request, Order $order, PurchaseService $purchases): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.Setting::int('upload_max_kb', 2048)],
        ], [], ['proof' => 'bukti transfer']);

        $purchases->payAdjustment($order, $request->user(), $data['proof']);

        return back()->with('success', 'Bukti transfer tagihan tambahan terkirim.');
    }

    public function rejectItems(Request $request, Order $order, PurchaseService $purchases): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $data = $request->validate(
            ['item_ids' => ['required', 'array', 'min:1'], 'item_ids.*' => ['integer', 'distinct']],
            ['item_ids.*.distinct' => 'Setiap barang hanya bisa dipilih sekali.'],
            ['item_ids' => 'barang']
        );

        $purchases->rejectItems($order, $request->user(), array_map('intval', $data['item_ids']));

        return back()->with('success', 'Barang ditolak. Penjual akan mengembalikan dana barang tersebut.');
    }

    public function rejectAll(Request $request, Order $order, PurchaseService $purchases): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $purchases->rejectAll($order, $request->user());

        return back()->with('success', 'Tagihan ditolak. Pesanan masuk proses refund penuh.');
    }

    public function received(Request $request, Order $order, FulfillmentService $fulfillment): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $fulfillment->confirmReceived($order, $request->user());

        return back()->with('success', 'Terima kasih! Jangan lupa beri ulasan untuk penjual.');
    }

    public function confirmRefund(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $refunds->confirm($order, $request->user());

        return back()->with('success', 'Refund dikonfirmasi. Pesanan selesai.');
    }

    public function disputeRefund(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'alasan']);

        $refunds->dispute($order, $request->user(), $data['reason']);

        return back()->with('success', 'Sengketa dibuka. Admin akan menengahi lewat chat sengketa.');
    }

    /** Komplain barang (dikirim/diterima): buka sengketa (PRD §5.11). */
    public function complain(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $data = $request->validate([
            'reason' => ['required', 'in:not_as_described,not_received,seller_unresponsive,other'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ], [], ['description' => 'penjelasan']);

        $refunds->openDispute($order, $request->user(), $data['reason'], $data['description']);

        return back()->with('success', 'Komplain dikirim. Admin akan menengahi lewat chat sengketa.');
    }

    private function ensureBuyer(Request $request, Order $order): void
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
    }
}
