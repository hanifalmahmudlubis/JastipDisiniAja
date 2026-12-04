<?php

namespace App\Policies;

use App\Models\CustomRequest;
use App\Models\User;

class CustomRequestPolicy
{
    /** Penjual pemilik trip yang menjawab (beri harga / tolak). */
    public function respond(User $user, CustomRequest $request): bool
    {
        return $user->isSeller() && $request->trip?->seller_id === $user->id;
    }

    public function cancel(User $user, CustomRequest $request): bool
    {
        return $request->buyer_id === $user->id;
    }
}
