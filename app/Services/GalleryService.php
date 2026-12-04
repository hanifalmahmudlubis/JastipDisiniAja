<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * CRUD galeri penjual. Gambar dikompres lewat ImageService dan disimpan di disk publik.
 */
class GalleryService
{
    public const MAX_PER_SELLER = 40;

    public function __construct(private ImageService $images) {}

    public function add(User $seller, UploadedFile $file, ?string $caption, ?int $tripId): GalleryImage
    {
        if (GalleryImage::query()->where('seller_id', $seller->id)->count() >= self::MAX_PER_SELLER) {
            throw new DomainRuleException('Galeri penuh (maks '.self::MAX_PER_SELLER.' gambar). Hapus beberapa gambar dulu.');
        }

        $image = new GalleryImage(['caption' => $caption]);
        $image->forceFill([
            'seller_id' => $seller->id,
            'trip_id' => $tripId,
            'path' => $this->images->storePublic($file, "gallery/{$seller->id}"),
        ])->save();

        return $image;
    }

    public function update(GalleryImage $image, ?string $caption, ?int $tripId, ?UploadedFile $replacement = null): GalleryImage
    {
        $oldPath = null;
        if ($replacement) {
            $oldPath = $image->path;
            $image->path = $this->images->storePublic($replacement, "gallery/{$image->seller_id}");
        }

        $image->forceFill(['caption' => $caption, 'trip_id' => $tripId])->save();
        $this->images->delete($oldPath);

        return $image;
    }

    public function delete(GalleryImage $image): void
    {
        $this->images->delete($image->path);
        $image->delete();
    }
}
