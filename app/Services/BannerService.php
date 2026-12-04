<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Banner;
use Illuminate\Http\UploadedFile;

/** CRUD banner beranda (admin). Gambar dikompres lewat ImageService; semua aksi diaudit. */
class BannerService
{
    public const MAX_BANNERS = 12;

    public function __construct(private ImageService $images, private AuditLogger $audit) {}

    public function create(array $data, UploadedFile $file): Banner
    {
        if (Banner::query()->count() >= self::MAX_BANNERS) {
            throw new DomainRuleException('Maksimal '.self::MAX_BANNERS.' banner. Hapus yang lama dulu.');
        }

        $banner = new Banner($data);
        $banner->forceFill(['path' => $this->images->storePublic($file, 'banners', 2000)])->save();
        $this->audit->log('banner.created', $banner, [], ['title' => $banner->title]);

        return $banner;
    }

    public function update(Banner $banner, array $data, ?UploadedFile $file): Banner
    {
        $oldPath = null;
        if ($file) {
            $oldPath = $banner->path;
            $banner->path = $this->images->storePublic($file, 'banners', 2000);
        }

        $banner->fill($data)->save();
        $this->images->delete($oldPath);
        $this->audit->log('banner.updated', $banner, [], ['title' => $banner->title, 'is_active' => $banner->is_active]);

        return $banner;
    }

    public function delete(Banner $banner): void
    {
        $this->audit->log('banner.deleted', $banner, ['title' => $banner->title]);
        $this->images->delete($banner->path);
        $banner->delete();
    }
}
