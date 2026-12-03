<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Trip;
use App\Models\User;

class ProductPolicy
{
    /** Menambah produk ke trip: hanya pemilik trip (penjual terverifikasi). */
    public function create(User $user, Trip $trip): bool
    {
        return $user->isSeller() && $user->id === $trip->seller_id;
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isSeller() && $user->id === $product->trip?->seller_id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }

    public function moderate(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
