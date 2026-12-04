<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConversationStatus;
use App\Enums\ConversationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inbox bantuan (PRD §5.12): percakapan "Hubungi Admin" dari pembeli/penjual, status buka/tutup.
 * Balasan dikirim lewat halaman chat biasa (admin adalah peserta percakapan).
 */
class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status') === 'closed' ? ConversationStatus::Closed : ConversationStatus::Open;

        return view('admin.support.index', [
            'conversations' => Conversation::query()
                ->where('type', ConversationType::Support)->where('status', $status)
                ->with(['users' => fn ($q) => $q->where('role', '!=', UserRole::Admin)->select('users.id', 'users.name', 'users.email')])
                ->with(['messages' => fn ($q) => $q->latest('id')->limit(1)])
                ->orderByDesc('last_message_at')->orderByDesc('id')
                ->paginate(25)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function close(Request $request, Conversation $conversation, AuditLogger $audit): RedirectResponse
    {
        return $this->setStatus($request, $conversation, ConversationStatus::Closed, $audit, 'Percakapan ditutup.');
    }

    public function reopen(Request $request, Conversation $conversation, AuditLogger $audit): RedirectResponse
    {
        return $this->setStatus($request, $conversation, ConversationStatus::Open, $audit, 'Percakapan dibuka lagi.');
    }

    private function setStatus(Request $request, Conversation $conversation, ConversationStatus $status, AuditLogger $audit, string $message): RedirectResponse
    {
        abort_unless($conversation->type === ConversationType::Support, 404);

        $old = $conversation->status;
        $conversation->forceFill(['status' => $status])->save();
        $audit->log('support.'.$status->value, $conversation, ['status' => $old], ['status' => $status]);

        return back()->with('success', $message);
    }
}
