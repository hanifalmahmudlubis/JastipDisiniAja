<?php

namespace App\Livewire;

use App\Exceptions\DomainRuleException;
use App\Models\CartItem;
use App\Services\CartService;
use Livewire\Component;

/**
 * Halaman keranjang per trip (PRD §5.5): ubah jumlah, hapus item, lanjut checkout per trip.
 */
class CartPage extends Component
{
    public function updateQty(CartService $cart, int $itemId, int $qty): void
    {
        $item = $this->ownedItem($itemId);

        try {
            $cart->update($item, $qty);
        } catch (DomainRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }

        $this->dispatch('cart-updated', count: $cart->count(auth()->user()));
    }

    public function remove(CartService $cart, int $itemId): void
    {
        $cart->remove($this->ownedItem($itemId));
        $this->dispatch('cart-updated', count: $cart->count(auth()->user()));
        $this->dispatch('toast', type: 'info', message: 'Item dihapus dari keranjang.');
    }

    /** Cegah IDOR: item harus milik user yang login. */
    private function ownedItem(int $itemId): CartItem
    {
        return CartItem::query()->whereKey($itemId)->where('user_id', auth()->id())->firstOrFail();
    }

    public function render(CartService $cart)
    {
        return view('livewire.cart-page', ['groups' => $cart->groupedByTrip(auth()->user())]);
    }
}
