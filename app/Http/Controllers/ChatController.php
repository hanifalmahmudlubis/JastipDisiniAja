<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Order;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Inbox & percakapan (PRD §5.8, DESIGN.md §5.6).
 */
class ChatController extends Controller
{
    public function index(Request $request, ChatService $chat): View
    {
        return view('chat.index', [
            'conversations' => $this->inbox($request->user()),
            'active' => null,
        ]);
    }

    public function show(Request $request, Conversation $conversation, ChatService $chat, AuditLogger $audit): View
    {
        $user = $request->user();
        abort_unless($user->can('view', $conversation), 404);

        if ($conversation->hasParticipant($user)) {
            $chat->markRead($conversation, $user);
        } else {
            // Admin membuka chat pribadi (dilaporkan/dispute) → dicatat (PRD §5.8).
            $audit->log('chat.admin_viewed', $conversation, [], ['type' => $conversation->type->value]);
        }

        return view('chat.index', [
            'conversations' => $this->inbox($user),
            'active' => $conversation,
        ]);
    }

    /** Tombol "Chat penjual" dari trip/produk/order. */
    public function start(Request $request, ChatService $chat): RedirectResponse
    {
        $data = $request->validate([
            'seller_id' => ['required', 'integer', Rule::exists('seller_profiles', 'user_id')->where('verification_status', 'approved')],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'trip_id' => ['nullable', 'integer', 'exists:trips,id'],
        ], ['seller_id.exists' => 'Penjual tidak ditemukan.']);

        $order = isset($data['order_id']) ? Order::find($data['order_id']) : null;
        if ($order) {
            abort_unless($order->isPartOf($request->user()) && $order->seller_id === (int) $data['seller_id'], 403);
        }

        $seller = User::findOrFail($data['seller_id']);
        $buyer = $request->user();
        $conversation = $order
            ? $chat->startBuyerSeller($order->buyer, $order->seller, $order)
            : $chat->startBuyerSeller($buyer, $seller);

        return redirect()->route('chat.show', $conversation);
    }

    public function support(Request $request, ChatService $chat): RedirectResponse
    {
        $data = $request->validate(['subject' => ['required', 'string', 'min:5', 'max:120']]);
        $conversation = $chat->startSupport($request->user(), $data['subject']);

        return redirect()->route('chat.show', $conversation)->with('success', 'Percakapan bantuan dibuat. Admin akan membalas secepatnya.');
    }

    /** "Sembunyikan dari tampilan saya" — riwayat tetap tersimpan untuk bukti sengketa (PRD §5.8). */
    public function hide(Request $request, Conversation $conversation, ChatService $chat): RedirectResponse
    {
        abort_unless($conversation->hasParticipant($request->user()), 404);
        $chat->hide($conversation, $request->user());

        return redirect()->route('chat.index')->with('success', 'Percakapan disembunyikan. Muncul lagi bila ada pesan baru.');
    }

    public function block(Request $request, Conversation $conversation, ChatService $chat): RedirectResponse
    {
        abort_unless($conversation->hasParticipant($request->user()), 404);

        $others = $conversation->users()->where('users.id', '!=', $request->user()->id)->get();
        foreach ($others as $other) {
            $chat->block($request->user(), $other);
        }

        return back()->with('success', 'Pengguna diblokir. Kalian tidak bisa saling mengirim pesan.');
    }

    private function inbox(User $user)
    {
        return Conversation::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id)->whereNull('hidden_at'))
            ->with(['users:id,name', 'users.sellerProfile:id,user_id,shop_name', 'order:id,code'])
            ->with(['messages' => fn ($q) => $q->latest('id')->limit(1)])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }
}
