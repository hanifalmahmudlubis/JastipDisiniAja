<?php

namespace App\Policies;

use App\Models\SellerProfile;
use App\Models\User;

class SellerProfilePolicy
{
    /** Dokumen identitas/selfie: hanya pemilik & admin (PRD §5.2, §11 UU PDP). */
    public function viewDocuments(User $user, SellerProfile $profile): bool
    {
        return $user->isAdmin() || $user->id === $profile->user_id;
    }

    public function verify(User $user, SellerProfile $profile): bool
    {
        return $user->isAdmin();
    }
}
