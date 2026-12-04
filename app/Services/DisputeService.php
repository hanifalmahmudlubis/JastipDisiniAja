<?php

namespace App\Services;

use App\Enums\DisputeDecision;
use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\DomainRuleException;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Format;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan sengketa oleh admin (PRD §5.11, desain §5.3). Platform tidak memegang uang:
 * admin memutuskan pesanan selesai, meminta penjual refund (nominal ditentukan admin),
 * atau menyatakan refund penjual sudah sah.
 */
class DisputeService
{
    public const OUTCOMES = [
        'complete' => 'Selesaikan pesanan (untuk penjual)',
        'refund' => 'Penjual wajib refund ke pembeli',
        'refund_confirmed' => 'Refund penjual sudah sah (pesanan direfund)',
    ];

    public function __construct(
        private OrderStatusService $status,
        private RefundService $refunds,
        private AuditLogger $audit,
        private ChatService $chat,
    ) {}

    public function markReviewing(Dispute $dispute, User $admin): void
    {
        if ($dispute->status !== DisputeStatus::Open) {
            return;
        }

        $dispute->forceFill(['status' => DisputeStatus::Reviewing])->save();
        $this->audit->log('dispute.reviewing', $dispute, ['status' => 'open'], ['status' => 'reviewing'], $admin);
    }

    public function decide(Dispute $dispute, User $admin, string $outcome, ?int $refundAmount, string $note): Dispute
    {
        if (! array_key_exists($outcome, self::OUTCOMES)) {
            throw new DomainRuleException('Pilihan keputusan tidak dikenal.');
        }

        $dispute = DB::transaction(function () use ($dispute, $admin, $outcome, $refundAmount, $note) {
            $dispute = Dispute::query()->whereKey($dispute->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($dispute->order_id)->lockForUpdate()->firstOrFail();

            if ($dispute->status === DisputeStatus::Decided) {
                throw new DomainRuleException('Sengketa ini sudah diputuskan.');
            }
            if ($order->status !== OrderStatus::Disputed) {
                throw new DomainRuleException('Pesanan tidak sedang dalam status sengketa.');
            }

            [$decision, $amount] = match ($outcome) {
                'complete' => [DisputeDecision::Seller, null],
                'refund' => [DisputeDecision::Buyer, $this->orderRefund($order, $admin, (int) $refundAmount, $note)],
                'refund_confirmed' => [DisputeDecision::Seller, $this->confirmRefund($order, $admin, $note)],
            };

            if ($outcome === 'complete') {
                $this->status->transition($order, OrderStatus::Completed, $admin, "Keputusan sengketa: {$note}");
            }

            $dispute->forceFill([
                'status' => DisputeStatus::Decided,
                'decision' => $decision,
                'refund_amount' => $amount,
                'decided_by' => $admin->id,
                'decision_note' => $note,
                'decided_at' => now(),
            ])->save();

            $this->audit->log('dispute.decided', $dispute, [], ['outcome' => $outcome, 'refund_amount' => $amount, 'note' => $note], $admin);

            return $dispute;
        });

        $this->announce($dispute, $admin, $outcome);

        return $dispute;
    }

    /** Batalkan refund lama yang belum selesai, buat refund baru sebesar keputusan admin. */
    private function orderRefund(Order $order, User $admin, int $amount, string $note): int
    {
        $max = $this->refunds->refundableAmount($order);
        if ($amount < 1 || $amount > $max) {
            throw new DomainRuleException('Nominal refund harus antara Rp1 dan '.Format::rupiah($max).' (dana yang diterima penjual).');
        }

        $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)
            ->update(['status' => PaymentStatus::Rejected->value, 'rejection_reason' => 'Diganti keputusan sengketa']);

        Payment::query()->forceCreate([
            'order_id' => $order->id,
            'type' => PaymentType::Refund,
            'amount' => $amount,
            'status' => PaymentStatus::Waiting,
            'provider' => 'manual',
        ]);

        $this->status->transition($order, OrderStatus::RefundRequested, $admin, 'Keputusan sengketa: refund '.Format::rupiah($amount).". {$note}");

        return $amount;
    }

    private function confirmRefund(Order $order, User $admin, string $note): int
    {
        $refund = $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)
            ->whereNotNull('proof_path')->latest('id')->first();
        if (! $refund) {
            throw new DomainRuleException('Belum ada bukti refund dari penjual yang bisa disahkan.');
        }

        // Tidak ada lompatan disputed → refunded (desain §5.3): lewat refund_requested dulu, keduanya tercatat.
        $this->status->transition($order, OrderStatus::RefundRequested, $admin, 'Keputusan sengketa: bukti refund penjual diperiksa admin');
        $refund->forceFill(['status' => PaymentStatus::Accepted, 'verified_by' => $admin->id, 'verified_at' => now()])->save();
        $this->status->transition($order, OrderStatus::Refunded, $admin, "Keputusan sengketa: bukti refund sah. {$note}");

        return $refund->amount;
    }

    /** Keputusan juga dikirim ke chat sengketa supaya kedua pihak membaca alasannya. */
    private function announce(Dispute $dispute, User $admin, string $outcome): void
    {
        $conversation = Conversation::query()->where('order_id', $dispute->order_id)->where('type', 'dispute')->first();
        if (! $conversation || ! $conversation->hasParticipant($admin)) {
            return;
        }

        $amount = $dispute->refund_amount ? ' ('.Format::rupiah($dispute->refund_amount).')' : '';
        try {
            $this->chat->send($conversation, $admin, 'Keputusan admin: '.self::OUTCOMES[$outcome].$amount.".\n".$dispute->decision_note);
        } catch (DomainRuleException) {
            // Pengumuman chat bersifat tambahan; keputusan tetap sah walau pesan gagal (mis. rate limit).
        }
    }
}
