<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Report;
use App\Models\SellerProfile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan file privat setelah cek policy (CLAUDE.md §Keamanan: upload private via controller).
 */
class PrivateFileController extends Controller
{
    public function sellerDocument(SellerProfile $profile, string $type): StreamedResponse
    {
        $column = match ($type) {
            'selfie' => 'selfie_path',
            'id_document' => 'id_document_path',
            default => abort(404),
        };

        Gate::authorize('viewDocuments', $profile);

        $path = $profile->getAttribute($column);
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return $this->stream($path);
    }

    /** Bukti bayar/refund: hanya pembeli & penjual order serta admin (PRD §5.6). */
    public function paymentProof(Payment $payment): StreamedResponse
    {
        Gate::authorize('viewPaymentProof', [Order::class, $payment]);

        abort_if(! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path), 404);

        return $this->stream($payment->proof_path);
    }

    /** Lampiran chat: hanya peserta (atau admin yang berhak melihat percakapan). */
    public function messageAttachment(Message $message): StreamedResponse
    {
        Gate::authorize('view', $message->conversation);

        abort_if(! $message->attachment_path || ! Storage::disk('local')->exists($message->attachment_path), 404);

        return $this->stream($message->attachment_path);
    }

    /** Foto struk (ke-n, urutan unik) — pihak order & admin. */
    public function receipt(Order $order, int $index): StreamedResponse
    {
        Gate::authorize('view', $order);

        $paths = $order->items()->whereNotNull('receipt_photo_path')->orderBy('id')->pluck('receipt_photo_path')->unique()->values();
        $path = $paths->get($index);
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return $this->stream($path);
    }

    /** Bukti laporan: pelapor & admin. */
    public function reportEvidence(Report $report): StreamedResponse
    {
        Gate::authorize('viewEvidence', $report);

        abort_if(! $report->evidence_path || ! Storage::disk('local')->exists($report->evidence_path), 404);

        return $this->stream($report->evidence_path);
    }

    private function stream(string $path): StreamedResponse
    {
        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
