<?php

namespace Tests\Feature\Seller;

use App\Models\GalleryImage;
use App\Models\Trip;
use App\Models\User;
use App\Services\GalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Galeri penjual: CRUD, otorisasi, dan tampil di beranda pembeli. */
class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function upload(User $seller, array $extra = []): GalleryImage
    {
        $this->actingAs($seller)->post('/seller/gallery', array_merge([
            'image' => UploadedFile::fake()->image('gedung-sate.jpg', 1200, 900),
            'caption' => 'Gedung Sate sore hari',
        ], $extra))->assertRedirect('/seller/gallery');

        return GalleryImage::query()->latest('id')->firstOrFail();
    }

    public function test_seller_adds_image_to_gallery(): void
    {
        $seller = User::factory()->seller()->create();
        $image = $this->upload($seller);

        Storage::disk('public')->assertExists($image->path);
        $this->assertSame($seller->id, $image->seller_id);

        $this->actingAs($seller)->get('/seller/gallery')->assertOk()->assertSee('Gedung Sate sore hari');

        // Tidak ada galeri umum di beranda; foto tampil lewat kartu jastip yang dikaitkan.
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertDontSee('Galeri jastiper');
    }

    public function test_linked_image_becomes_trip_card_image(): void
    {
        $seller = User::factory()->seller()->create();
        $trip = Trip::factory()->open()->create(['seller_id' => $seller->id]);
        $image = $this->upload($seller, ['trip_id' => $trip->id]);

        $this->get('/trips')->assertOk()->assertSee($image->url(), false);
        $this->get("/trips/{$trip->id}")->assertOk()->assertSee($image->url(), false);
    }

    public function test_seller_can_update_replace_and_delete(): void
    {
        $seller = User::factory()->seller()->create();
        $image = $this->upload($seller);
        $oldPath = $image->path;

        $this->put("/seller/gallery/{$image->id}", [
            'caption' => 'Judul baru', 'image' => UploadedFile::fake()->image('baru.png', 800, 600),
        ])->assertRedirect('/seller/gallery');

        $image->refresh();
        $this->assertSame('Judul baru', $image->caption);
        $this->assertNotSame($oldPath, $image->path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($image->path);

        $this->delete("/seller/gallery/{$image->id}")->assertRedirect('/seller/gallery');
        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_other_seller_buyer_and_guest_cannot_manage(): void
    {
        $owner = User::factory()->seller()->create();
        $image = $this->upload($owner);

        $this->actingAs(User::factory()->seller()->create())->get("/seller/gallery/{$image->id}/edit")->assertForbidden();
        $this->put("/seller/gallery/{$image->id}", ['caption' => 'curang'])->assertForbidden();
        $this->delete("/seller/gallery/{$image->id}")->assertForbidden();

        $this->actingAs(User::factory()->create())->get('/seller/gallery')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/seller/gallery')->assertForbidden();

        $this->assertModelExists($image);
        $this->assertSame('Gedung Sate sore hari', $image->fresh()->caption);
    }

    public function test_validation_and_trip_ownership(): void
    {
        $seller = User::factory()->seller()->create();
        $foreignTrip = Trip::factory()->open()->create();

        $this->actingAs($seller)->post('/seller/gallery', [])->assertSessionHasErrors('image');
        $this->post('/seller/gallery', ['image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')])->assertSessionHasErrors('image');
        $this->post('/seller/gallery', ['image' => UploadedFile::fake()->image('a.jpg'), 'caption' => str_repeat('x', 121)])->assertSessionHasErrors('caption');
        $this->post('/seller/gallery', ['image' => UploadedFile::fake()->image('a.jpg'), 'trip_id' => $foreignTrip->id])->assertSessionHasErrors('trip_id');

        $this->assertDatabaseCount('gallery_images', 0);
    }

    public function test_gallery_limit_per_seller(): void
    {
        $seller = User::factory()->seller()->create();
        for ($i = 0; $i < GalleryService::MAX_PER_SELLER; $i++) {
            GalleryImage::query()->forceCreate(['seller_id' => $seller->id, 'path' => "gallery/{$seller->id}/{$i}.jpg"]);
        }

        $this->actingAs($seller)->post('/seller/gallery', ['image' => UploadedFile::fake()->image('lagi.jpg')])->assertSessionHas('error');
        $this->assertSame(GalleryService::MAX_PER_SELLER, GalleryImage::query()->count());
    }
}
