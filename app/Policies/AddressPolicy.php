<?php

namespace App\Policies;

use App\Models\Address;
use App\Models\User;

class AddressPolicy
{
    public function update(User $user, Address $address): bool
    {
        return $user->id === $address->user_id;
    }

    public function delete(User $user, Address $address): bool
    {
        return $this->update($user, $address);
    }

    /** Dipakai checkout: hanya alamat milik pembeli sendiri. */
    public function use(User $user, Address $address): bool
    {
        return $this->update($user, $address);
    }
}
