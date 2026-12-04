<?php

namespace App\Livewire;

use App\Exceptions\DomainRuleException;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Tombol "Titip" pada kartu produk: pilih varian & jumlah, lalu tambah ke keranjang tanpa reload.
 */
class AddToCart extends Component
{
    public Product $product;

    public int $qty = 1;

    public string $variant = '';

    public bool $compact = false;

    public function add(CartService $cart): mixed
    {
        $user = auth()->user();
        if (! $user) {
            return $this->redirectRoute('login');
        }

        if (RateLimiter::tooManyAttempts('cart:'.$user->id, 30)) {
            $this->dispatch('toast', type: 'error', message: 'Terlalu cepat. Coba lagi sebentar.');

            return null;
        }
        RateLimiter::hit('cart:'.$user->id, 60);

        try {
            $cart->add($user, $this->product, max(1, $this->qty), $this->variant ?: null);
        } catch (DomainRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return null;
        }

        $this->dispatch('cart-updated', count: $cart->count($user));
        $this->dispatch('toast', type: 'success', message: "{$this->product->name} masuk keranjang.");
        $this->qty = 1;

        return null;
    }

    public function render()
    {
        return view('livewire.add-to-cart', [
            'variants' => $this->product->variantOptions(),
            'available' => $this->product->remainingQuota(),
        ]);
    }
}
