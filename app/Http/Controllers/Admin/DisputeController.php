<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConversationType;
use App\Enums\DisputeStatus;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Services\DisputeService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Sengketa (PRD §5.11): admin melihat riwayat, bukti bayar, struk, chat; lalu memutuskan.
 */
class DisputeController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), array_column(DisputeStatus::cases(), 'value'), true) ? $request->query('status') : null;

        return view('admin.disputes.index', [
            'disputes' => Dispute::query()->with(['order:id,code,status,grand_total,buyer_id,seller_id', 'order.buyer:id,name', 'order.seller:id,name'])
                ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', DisputeStatus::Decided))
                ->oldest('id')->paginate(25)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Dispute $dispute, RefundService $refunds): View
    {
        $dispute->load(['opener:id,name', 'decider:id,name']);
        $order = $dispute->order()->with([
            'buyer:id,name,email', 'seller:id,name,email', 'trip:id,title', 'items', 'pickupPoint.city',
            'payments.verifier:id,name', 'histories.actor:id,name', 'shipment',
        ])->firstOrFail();

        return view('admin.disputes.show', [
            'dispute' => $dispute,
            'order' => $order,
            'receiptCount' => $order->items->pluck('receipt_photo_path')->filter()->unique()->count(),
            'conversation' => Conversation::query()->where('order_id', $order->id)->where('type', ConversationType::Dispute)->first(),
            'refundable' => $refunds->refundableAmount($order),
        ]);
    }

    public function review(Request $request, Dispute $dispute, DisputeService $disputes): RedirectResponse
    {
        $disputes->markReviewing($dispute, $request->user());

        return back()->with('success', 'Sengketa ditandai sedang ditinjau.');
    }

    public function decide(Request $request, Dispute $dispute, DisputeService $disputes): RedirectResponse
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(DisputeService::OUTCOMES))],
            'refund_amount' => ['nullable', 'required_if:outcome,refund', 'integer', 'min:1'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ], [], ['outcome' => 'keputusan', 'refund_amount' => 'nominal refund', 'note' => 'alasan keputusan']);

        $disputes->decide($dispute, $request->user(), $data['outcome'], isset($data['refund_amount']) ? (int) $data['refund_amount'] : null, $data['note']);

        return redirect()->route('admin.disputes.index')->with('success', 'Keputusan sengketa disimpan dan diumumkan di chat sengketa.');
    }
}
