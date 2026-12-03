<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Exceptions\DomainRuleException;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Trip;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Produk dalam Open Jastip (PRD §5.4). Konten terlarang otomatis ditahan (held) untuk direview admin.
 */
class ProductService
{
    public const MAX_IMAGES = 5;

    public function __construct(private ImageService $images, private ContentModeration $moderation) {}

    /** @param list<UploadedFile> $images */
    public function create(Trip $trip, array $data, array $images = []): Product
    {
        $this->ensureImageLimit(0, count($images));

        return DB::transaction(function () use ($trip, $data, $images) {
            $product = new Product($data);
            $product->trip_id = $trip->id;
            $this->applyModeration($product);
            $product->save();
            $this->storeImages($product, $images, 0);

            return $product;
        });
    }

    /**
     * @param  list<UploadedFile>  $newImages
     * @param  list<int>  $removeImageIds
     */
    public function update(Product $product, array $data, array $newImages = [], array $removeImageIds = []): Product
    {
        $remaining = $product->images()->whereNotIn('id', $removeImageIds)->count();
        $this->ensureImageLimit($remaining, count($newImages));

        return DB::transaction(function () use ($product, $data, $newImages, $removeImageIds) {
            $product->fill($data);
            // Produk yang disembunyikan admin/penjual tidak otomatis aktif lagi; yang ditahan dicek ulang.
            if ($product->status !== ProductStatus::Hidden) {
                $this->applyModeration($product);
            }
            $product->save();

            foreach ($product->images()->whereIn('id', $removeImageIds)->get() as $image) {
                $this->images->delete($image->path);
                $image->delete();
            }
            $this->storeImages($product, $newImages, (int) $product->images()->max('sort') + 1);

            return $product;
        });
    }

    /** Produk yang pernah dipesan hanya disembunyikan agar riwayat order tetap utuh. */
    public function delete(Product $product): void
    {
        if (OrderItem::where('product_id', $product->id)->exists()) {
            $product->forceFill(['status' => ProductStatus::Hidden])->save();

            return;
        }

        $product->delete();
    }

    private function applyModeration(Product $product): void
    {
        $reason = $this->moderation->holdReasonFor($product);
        $product->forceFill([
            'status' => $reason ? ProductStatus::Held : ProductStatus::Active,
            'held_reason' => $reason,
        ]);
    }

    /** @param list<UploadedFile> $images */
    private function storeImages(Product $product, array $images, int $startSort): void
    {
        foreach (array_values($images) as $i => $file) {
            $product->images()->create([
                'path' => $this->images->storePublic($file, 'products'),
                'sort' => $startSort + $i,
            ]);
        }
    }

    private function ensureImageLimit(int $existing, int $adding): void
    {
        if ($existing + $adding > self::MAX_IMAGES) {
            throw new DomainRuleException('Maksimal '.self::MAX_IMAGES.' foto per produk.');
        }
    }
}
