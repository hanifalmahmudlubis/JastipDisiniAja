<?php

namespace App\Policies;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;

class TripPolicy
{
    /** Publik hanya untuk status publik; draft/hidden/cancelled hanya pemilik & admin. */
    public function view(?User $user, Trip $trip): bool
    {
        if ($trip->status->isPublic() && $trip->status !== TripStatus::Cancelled) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || $user->id === $trip->seller_id);
    }

    public function create(User $user): bool
    {
        return $user->isSeller();
    }

    public function update(User $user, Trip $trip): bool
    {
        return $user->isSeller() && $user->id === $trip->seller_id;
    }

    public function delete(User $user, Trip $trip): bool
    {
        return $this->update($user, $trip);
    }

    public function changeStatus(User $user, Trip $trip): bool
    {
        return $this->update($user, $trip);
    }

    public function moderate(User $user, Trip $trip): bool
    {
        return $user->isAdmin();
    }
}
