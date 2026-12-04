<?php

namespace App\Http\Controllers\Seller;

use App\Enums\FulfillmentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Services\FulfillmentService;
use App\Services\PurchaseService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Aksi penjual setelah pesanan dibayar: struk & harga aktual, verifikasi tagihan tambahan,
 * kirim / siap ambil, verifikasi kode ambil, unggah bukti refund. Order penjual lain → 404.
 */
class FulfillmentController extends Controller
{
    public function purchase(Request $request, Order $order, PurchaseService $purchases): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $maxKb = Setting::int('upload_max_kb', 2048);

        $data = $request->validate([
            'actual_prices' => ['required', 'array'],
            'actual_prices.*' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'shipping_cost' => [$order->fulfillment_method === FulfillmentMethod::Delivery ? 'required' : 'nullable', 'integer', 'min:0', 'max:100000000'],
            'receipts' => ['required', 'array', 'min:1', 'max:5'],
            'receipts.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', "max:{$maxKb}"],
        ], [], ['actual_prices.*' => 'harga aktual', 'shipping_cost' => 'ongkir', 'receipts' => 'foto struk']);

        $purchases->recordPurchase($order, $request->user(), $data['actual_prices'], $data['shipping_cost'] ?? null, $data['receipts']);

        return back()->with('success', 'Struk tersimpan. Pembeli diberi tahu bila ada penyesuaian harga.');
    }

    public function verifyAdjustment(Request $request, Order $order, PurchaseService $purchases): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $purchases->verifyAdjustment($order, $request->user());

        return back()->with('success', 'Tagihan tambahan lunas. Lanjutkan pengiriman atau siapkan untuk diambil.');
    }

    public function ship(Request $request, Order $order, FulfillmentService $fulfillment): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:50'],
            'tracking_no' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-]+$/'],
            'package_photo' => ['nullable', 'image', 'max:'.Setting::int('upload_max_kb', 2048)],
        ], ['tracking_no.regex' => 'Nomor resi hanya huruf, angka, dan tanda hubung.'], ['tracking_no' => 'nomor resi', 'courier' => 'kurir']);

        $fulfillment->ship($order, $request->user(), $data['courier'], $data['tracking_no'], $request->file('package_photo'));

        return back()->with('success', 'Pesanan ditandai dikirim. Pembeli mendapat nomor resi.');
    }

    public function readyForPickup(Request $request, Order $order, FulfillmentService $fulfillment): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $data = $request->validate(['pickup_schedule' => ['required', 'string', 'min:5', 'max:120']], [], ['pickup_schedule' => 'jadwal ambil']);

        $fulfillment->readyForPickup($order, $request->user(), $data['pickup_schedule']);

        return back()->with('success', 'Pembeli diberi tahu bahwa pesanan siap diambil.');
    }

    public function verifyPickup(Request $request, Order $order, FulfillmentService $fulfillment): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $data = $request->validate(['code' => ['required', 'digits:6']], ['code.digits' => 'Kode ambil terdiri dari 6 angka.'], ['code' => 'kode ambil']);

        $fulfillment->verifyPickupCode($order, $request->user(), $data['code']);

        return back()->with('success', 'Kode cocok. Pesanan diserahkan ke pembeli.');
    }

    public function refundProof(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $this->ensureOwn($request, $order);
        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.Setting::int('upload_max_kb', 2048)],
        ], [], ['proof' => 'bukti refund']);

        $refunds->uploadProof($order, $request->user(), $data['proof']);

        return back()->with('success', 'Bukti refund terkirim ke pembeli.');
    }

    private function ensureOwn(Request $request, Order $order): void
    {
        abort_unless($request->user()->can('manage', $order), 404);
    }
}
