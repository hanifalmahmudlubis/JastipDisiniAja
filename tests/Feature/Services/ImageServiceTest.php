<?php

namespace Tests\Feature\Services;

use App\Exceptions\DomainRuleException;
use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_large_image_is_resized_to_max_side(): void
    {
        $path = app(ImageService::class)->storePublic(UploadedFile::fake()->image('besar.jpg', 3000, 2000), 'products');

        Storage::disk('public')->assertExists($path);
        $this->assertStringStartsWith('products/', $path);
        [$w, $h] = getimagesize(Storage::disk('public')->path($path));
        $this->assertSame(1600, max($w, $h));
        $this->assertSame(1067, min($w, $h));
    }

    public function test_small_image_is_not_upscaled(): void
    {
        $path = app(ImageService::class)->storePublic(UploadedFile::fake()->image('kecil.png', 800, 600), 'covers');

        [$w, $h] = getimagesize(Storage::disk('public')->path($path));
        $this->assertSame([800, 600], [$w, $h]);
    }

    public function test_file_name_is_random_not_original(): void
    {
        $path = app(ImageService::class)->storePublic(UploadedFile::fake()->image('nama-asli-ku.jpg', 100, 100), 'products');

        $this->assertStringNotContainsString('nama-asli-ku', $path);
    }

    public function test_image_with_too_many_pixels_is_rejected_before_decoding(): void
    {
        // Gambar valid 300×300 (90.000 piksel) dengan batas 50.000 piksel → ditolak dari header saja.
        $file = UploadedFile::fake()->image('besar.png', 300, 300);

        try {
            app(ImageService::class)->storePublic($file, 'products', 1600, 50_000);
            $this->fail('Gambar melebihi batas piksel seharusnya ditolak.');
        } catch (DomainRuleException $e) {
            $this->assertStringContainsString('terlalu besar', $e->getMessage());
        }

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_delete_removes_file_and_tolerates_null(): void
    {
        $service = app(ImageService::class);
        $path = $service->storePublic(UploadedFile::fake()->image('a.jpg', 50, 50), 'products');

        $service->delete($path);
        $service->delete(null);

        Storage::disk('public')->assertMissing($path);
    }
}
