<?php

namespace App\Services;

use App\Enums\FulfillmentMethod;
use App\Enums\ItemStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Pembelian barang & tagihan tambahan (desain §5.4, PRD §5.7).
 * delta = Σ(aktual − estimasi) × qty (item aktif) + ongkir (khusus dikirim).
 */
class PurchaseService
{
    public function __construct(private OrderStatusService $status) {}

    /**
     * @param  array<int|string, int>  $actualPrices  order_item_id => harga aktual per unit
     * @param  list<UploadedFile>  $receipts
     */
    public function recordPurchase(Order $order, User $seller, array $actualPrices, ?int $shippingCost, array $receipts): Order
    {
        if ($order->status !== OrderStatus::Paid) {
            throw new DomainRuleException('Struk hanya bisa diunggah untuk pesanan yang sudah dibayar.');
        }
        if ($order->fulfillment_method === FulfillmentMethod::Delivery && $shippingCost === null) {
            throw new DomainRuleException('Isi ongkir untuk pesanan yang dikirim.');
        }

        $items = $order->items()->where('status', ItemStatus::Active)->get();
        foreach ($items as $item) {
            if (! array_key_exists($item->id, $actualPrices)) {
                throw new DomainRuleException("Isi harga aktual untuk \"{$item->product_name_snapshot}\".");
            }
        }

        $paths = array_map(fn (UploadedFile $f) => $f->store("receipts/{$order->id}", 'local'), $receipts);

        return DB::transaction(function () use ($order, $seller, $actualPrices, $shippingCost, $items, $paths) {
            $priceDelta = 0;
            foreach ($items as $i => $item) {
                $actual = (int) $actualPrices[$item->id];
                $priceDelta += ($actual - $item->estimated_price) * $item->qty;
                $item->forceFill([
                    'actual_price' => $actual,
                    'receipt_photo_path' => $paths[$i] ?? ($paths[0] ?? null),
                ])->save();
            }

            $shipping = $order->fulfillment_method === FulfillmentMethod::Delivery ? (int) $shippingCost : 0;
            $delta = $priceDelta + $shipping;

            $order->forceFill([
                'shipping_cost' => $shipping,
                'adjustment_total' => $priceDelta,
                'grand_total' => $order->subtotal_estimated + $order->fee_total + $shipping + $priceDelta,
            ])->save();

            $this->status->transition($order, OrderStatus::Purchased, $seller, 'Barang sudah dibeli, struk diunggah');

            if ($delta > 0) {
                $this->createPayment($order, PaymentType::Adjustment, $delta);
                $this->status->transition($order, OrderStatus::PriceAdjustment, $seller,
                    'Tagihan tambahan '.Format::rupiah($delta));
            } elseif ($delta < 0) {
                $this->createPayment($order, PaymentType::Refund, -$delta);
            }

            return $order->fresh();
        });
    }

    /** Pembeli setuju & mengunggah bukti bayar tagihan tambahan. */
    public function payAdjustment(Order $order, User $buyer, UploadedFile $proof): Payment
    {
        $this->expect($order, OrderStatus::PriceAdjustment);
        $bill = $this->openBill($order, PaymentType::Adjustment);

        $bill->forceFill([
            'proof_path' => $proof->store("payment-proofs/{$order->id}", 'local'),
            'proof_uploaded_at' => now(),
            'status' => PaymentStatus::Waiting,
            'rejection_reason' => null,
        ])->save();

        return $bill;
    }

    /** Penjual memverifikasi transfer tagihan tambahan → lanjut kirim/ambil. */
    public function verifyAdjustment(Order $order, User $seller): void
    {
        $this->expect($order, OrderStatus::PriceAdjustment);
        $bill = $this->openBill($order, PaymentType::Adjustment);
        if (! $bill->proof_path) {
            throw new DomainRuleException('Pembeli belum mengunggah bukti transfer tagihan tambahan.');
        }

        DB::transaction(function () use ($order, $seller, $bill) {
            $bill->forceFill(['status' => PaymentStatus::Accepted, 'verified_by' => $seller->id, 'verified_at' => now()])->save();
            $this->status->transition($order, OrderStatus::Purchased, $seller, 'Tagihan tambahan lunas');
        });
    }

    /**
     * Pembeli menolak item tertentu yang harganya naik (PRD §5.7, desain §5.4).
     * Item ditolak → status rejected, kuota kembali, nilai yang sudah dibayar direfund.
     *
     * @param  list<int>  $itemIds
     */
    public function rejectItems(Order $order, User $buyer, array $itemIds): Order
    {
        $this->expect($order, OrderStatus::PriceAdjustment);
        $itemIds = array_values(array_unique(array_map('intval', $itemIds)));

        return DB::transaction(function () use ($order, $buyer, $itemIds) {
            // Kunci order agar dua permintaan tolak bersamaan tidak menggandakan refund/kuota (review Sprint 5).
            $this->expect(Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail(), OrderStatus::PriceAdjustment);
            $this->assertBillNotPaid($order);

            $items = $order->items()->where('status', ItemStatus::Active)->lockForUpdate()->get()->keyBy('id');
            $refund = 0;

            foreach ($itemIds as $id) {
                $item = $items->get($id);
                if (! $item || $item->actual_price === null || $item->actual_price <= $item->estimated_price) {
                    throw new DomainRuleException('Hanya barang yang harganya naik yang bisa ditolak.');
                }
                $refund += ($item->estimated_price + $item->jastip_fee) * $item->qty;
                $item->forceFill(['status' => ItemStatus::Rejected])->save();
                Product::withTrashed()->whereKey($item->product_id)->update([
                    'sold_count' => DB::raw("CASE WHEN sold_count > {$item->qty} THEN sold_count - {$item->qty} ELSE 0 END"),
                ]);
            }

            $active = $order->items()->where('status', ItemStatus::Active)->get();
            if ($active->isEmpty()) {
                $this->enterFullRefund($order, $buyer, 'Semua barang ditolak pembeli');

                return $order->fresh();
            }

            // Hitung ulang total & tagihan dari item yang tersisa.
            $subtotal = (int) $active->sum(fn ($i) => $i->estimated_price * $i->qty);
            $fees = (int) $active->sum(fn ($i) => $i->jastip_fee * $i->qty);
            $priceDelta = (int) $active->sum(fn ($i) => ((int) $i->actual_price - $i->estimated_price) * $i->qty);
            $order->forceFill([
                'subtotal_estimated' => $subtotal,
                'fee_total' => $fees,
                'adjustment_total' => $priceDelta,
                'grand_total' => $subtotal + $fees + $order->shipping_cost + $priceDelta,
            ])->save();

            $remaining = $priceDelta + $order->shipping_cost;
            // Sisa negatif (barang tersisa lebih murah dari estimasi) → kelebihan ikut dikembalikan.
            $this->createPayment($order, PaymentType::Refund, $refund + max(0, -$remaining));

            $bill = $this->openBill($order, PaymentType::Adjustment);
            if ($remaining > 0) {
                $bill->forceFill(['amount' => $remaining])->save();
            } else {
                $bill->forceFill(['status' => PaymentStatus::Rejected, 'rejection_reason' => 'Tidak ada sisa tagihan'])->save();
                // Pembeli tidak boleh langsung memindahkan ke "dibeli" — dilakukan sebagai sistem atas keputusannya.
                $this->status->transition($order, OrderStatus::Purchased, null, 'Barang yang naik harga ditolak pembeli, tidak ada sisa tagihan');
            }

            return $order->fresh();
        });
    }

    /** Pembeli menolak seluruh tagihan tambahan (termasuk ongkir) → refund penuh. */
    public function rejectAll(Order $order, User $buyer): void
    {
        $this->expect($order, OrderStatus::PriceAdjustment);

        DB::transaction(function () use ($order, $buyer) {
            $this->expect(Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail(), OrderStatus::PriceAdjustment);
            $this->assertBillNotPaid($order);
            $this->enterFullRefund($order, $buyer, 'Pembeli menolak tagihan tambahan');
        });
    }

    /**
     * Masuk refund penuh: tagihan & refund parsial yang masih terbuka dibatalkan, supaya refund dibuat
     * ulang untuk SELURUH dana yang sudah diterima penjual (review Sprint 5).
     */
    private function enterFullRefund(Order $order, User $buyer, string $note): void
    {
        $this->cancelBill($order);
        $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)->whereNull('proof_path')
            ->update(['status' => PaymentStatus::Rejected->value, 'rejection_reason' => 'Digabung ke refund penuh']);
        $this->status->transition($order, OrderStatus::RefundRequested, $buyer, $note);
    }

    /** Tagihan tidak boleh berubah setelah pembeli mengunggah bukti transfernya. */
    private function assertBillNotPaid(Order $order): void
    {
        $paid = $order->payments()->where('type', PaymentType::Adjustment)->where('status', PaymentStatus::Waiting)
            ->whereNotNull('proof_path')->exists();
        if ($paid) {
            throw new DomainRuleException('Kamu sudah mengunggah bukti bayar tagihan ini, jadi tidak bisa menolaknya lagi. Hubungi penjual lewat chat.');
        }
    }

    private function createPayment(Order $order, PaymentType $type, int $amount): Payment
    {
        return Payment::query()->forceCreate([
            'order_id' => $order->id,
            'type' => $type,
            'amount' => $amount,
            'status' => PaymentStatus::Waiting,
            'provider' => 'manual',
        ]);
    }

    private function openBill(Order $order, PaymentType $type): Payment
    {
        $bill = $order->payments()->where('type', $type)->where('status', PaymentStatus::Waiting)->latest('id')->first();
        if (! $bill) {
            throw new DomainRuleException('Tagihan tidak ditemukan.');
        }

        return $bill;
    }

    private function cancelBill(Order $order): void
    {
        $order->payments()->where('type', PaymentType::Adjustment)->where('status', PaymentStatus::Waiting)
            ->update(['status' => PaymentStatus::Rejected->value, 'rejection_reason' => 'Ditolak pembeli']);
    }

    private function expect(Order $order, OrderStatus $status): void
    {
        if ($order->status !== $status) {
            throw new DomainRuleException("Aksi ini hanya untuk pesanan berstatus \"{$status->label()}\".");
        }
    }
}
