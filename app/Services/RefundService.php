<?php

namespace App\Services;

use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\DomainRuleException;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Refund manual (desain §5.5): penjual unggah bukti → pembeli konfirmasi / auto setelah N hari /
 * pembeli menolak → sengketa. Juga melayani refund selisih saat harga lebih murah.
 */
class RefundService
{
    public function __construct(private OrderStatusService $status, private ChatService $chat) {}

    /** Jumlah yang harus dikembalikan untuk refund penuh = total yang sudah diterima penjual. */
    public function refundableAmount(Order $order): int
    {
        $received = (int) $order->payments()->whereIn('type', [PaymentType::Payment, PaymentType::Adjustment])
            ->where('status', PaymentStatus::Accepted)->sum('amount');

        // Transfer sudah dikirim tapi belum sempat diverifikasi (mis. trip dibatalkan saat menunggu verifikasi):
        // pakai nominal transfer yang buktinya sudah diunggah.
        if ($received === 0) {
            $received = (int) $order->payments()->where('type', PaymentType::Payment)->where('status', PaymentStatus::Waiting)
                ->whereNotNull('proof_path')->latest('id')->value('amount');
        }

        $alreadyRefunded = (int) $order->payments()->where('type', PaymentType::Refund)
            ->where('status', PaymentStatus::Accepted)->sum('amount');

        return max(0, $received - $alreadyRefunded);
    }

    public function uploadProof(Order $order, User $seller, UploadedFile $proof): Payment
    {
        $path = $proof->store("refund-proofs/{$order->id}", 'local');

        return DB::transaction(function () use ($order, $path) {
            $refund = $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)->latest('id')->first();

            if (! $refund) {
                if ($order->status !== OrderStatus::RefundRequested) {
                    throw new DomainRuleException('Tidak ada refund yang perlu dibayar untuk pesanan ini.');
                }
                $refund = Payment::query()->forceCreate([
                    'order_id' => $order->id,
                    'type' => PaymentType::Refund,
                    'amount' => $this->refundableAmount($order),
                    'status' => PaymentStatus::Waiting,
                    'provider' => 'manual',
                ]);
            }

            $refund->forceFill(['proof_path' => $path, 'proof_uploaded_at' => now()])->save();

            // Refund selisih (pesanan tetap berjalan) langsung dianggap selesai dari sisi penjual.
            if ($order->status !== OrderStatus::RefundRequested) {
                $refund->forceFill(['status' => PaymentStatus::Accepted, 'verified_at' => now()])->save();
            }

            return $refund;
        });
    }

    public function confirm(Order $order, User $buyer): void
    {
        DB::transaction(function () use ($order, $buyer) {
            $refund = $this->pendingProof($order);
            $refund->forceFill(['status' => PaymentStatus::Accepted, 'buyer_confirmed_at' => now(), 'verified_at' => now()])->save();
            $this->status->transition($order, OrderStatus::Refunded, $buyer, 'Pembeli mengonfirmasi dana diterima');
        });
    }

    public function dispute(Order $order, User $buyer, string $reason): Dispute
    {
        return DB::transaction(function () use ($order, $buyer, $reason) {
            $this->pendingProof($order)->forceFill(['buyer_rejected_at' => now()])->save();

            return $this->openDispute($order, $buyer, 'refund_not_received', $reason);
        });
    }

    /** Membuka sengketa + chat sengketa (pembeli, penjual, admin). Dipakai juga untuk komplain lain. */
    public function openDispute(Order $order, User $opener, string $reason, string $description): Dispute
    {
        if ($order->dispute()->exists()) {
            throw new DomainRuleException('Pesanan ini sudah dalam sengketa.');
        }

        $this->status->transition($order, OrderStatus::Disputed, $opener, $description);

        $dispute = new Dispute(['reason' => $reason, 'description' => $description]);
        $dispute->forceFill(['order_id' => $order->id, 'opened_by' => $opener->id, 'status' => DisputeStatus::Open])->save();

        $this->chat->startDispute($order);

        return $dispute;
    }

    private function pendingProof(Order $order): Payment
    {
        if ($order->status !== OrderStatus::RefundRequested) {
            throw new DomainRuleException('Pesanan tidak sedang dalam proses refund.');
        }
        $refund = $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)
            ->whereNotNull('proof_path')->latest('id')->first();
        if (! $refund) {
            throw new DomainRuleException('Penjual belum mengunggah bukti refund.');
        }

        return $refund;
    }
}
