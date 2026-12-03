<?php

namespace App\Policies;

use App\Models\PickupPoint;
use App\Models\User;

class PickupPointPolicy
{
    public function update(User $user, PickupPoint $point): bool
    {
        return $user->isSeller() && $user->id === $point->seller_id;
    }

    public function delete(User $user, PickupPoint $point): bool
    {
        return $this->update($user, $point);
    }
}
