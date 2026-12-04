<?php

namespace App\Policies;

use App\Models\GalleryImage;
use App\Models\User;

class GalleryImagePolicy
{
    /** Hanya penjual pemilik gambar yang boleh mengubah/menghapus. */
    public function update(User $user, GalleryImage $image): bool
    {
        return $user->isSeller() && $user->id === $image->seller_id;
    }

    public function delete(User $user, GalleryImage $image): bool
    {
        return $this->update($user, $image);
    }
}
