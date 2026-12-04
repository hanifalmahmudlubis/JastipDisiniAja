<?php

namespace Tests\Feature\Admin;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Banner beranda dikelola admin: CRUD, otorisasi, validasi, dan tampil di beranda. */
class BannerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    private function create(array $extra = []): Banner
    {
        $this->actingAs($this->admin)->post('/admin/banners', array_merge([
            'image' => UploadedFile::fake()->image('promo.jpg', 1600, 600),
            'title' => 'Promo jastip akhir tahun', 'link_url' => '/trips', 'sort' => 1, 'is_active' => '1',
        ], $extra))->assertRedirect('/admin/banners');

        return Banner::query()->latest('id')->firstOrFail();
    }

    public function test_admin_creates_banner_and_it_shows_on_home(): void
    {
        $banner = $this->create();

        Storage::disk('public')->assertExists($banner->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'banner.created', 'target_id' => $banner->id]);
        $this->get('/')->assertOk()->assertSee($banner->url(), false)->assertSee('Promo jastip akhir tahun');
    }

    public function test_inactive_banner_is_hidden_and_default_banner_shows(): void
    {
        $banner = $this->create(['is_active' => '0']);

        $this->get('/')->assertOk()->assertDontSee($banner->url(), false)->assertSee('Titip oleh-oleh dari kota mana saja');
    }

    public function test_admin_updates_and_deletes_banner(): void
    {
        $banner = $this->create();
        $old = $banner->path;

        $this->put("/admin/banners/{$banner->id}", ['title' => 'Judul baru', 'image' => UploadedFile::fake()->image('baru.png', 1600, 600), 'is_active' => '1'])
            ->assertRedirect('/admin/banners');
        $banner->refresh();
        $this->assertSame('Judul baru', $banner->title);
        Storage::disk('public')->assertMissing($old);

        $this->delete("/admin/banners/{$banner->id}")->assertRedirect('/admin/banners');
        $this->assertModelMissing($banner);
        Storage::disk('public')->assertMissing($banner->path);
    }

    public function test_validation_rejects_bad_link_and_missing_image(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', [])->assertSessionHasErrors('image');
        $this->post('/admin/banners', ['image' => UploadedFile::fake()->image('a.jpg'), 'link_url' => 'javascript:alert(1)'])->assertSessionHasErrors('link_url');
        $this->post('/admin/banners', ['image' => UploadedFile::fake()->image('a.jpg'), 'link_url' => '//evil.example'])->assertSessionHasErrors('link_url');
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_non_admin_cannot_manage_banners(): void
    {
        foreach ([User::factory()->create(), User::factory()->seller()->create()] as $user) {
            $this->actingAs($user)->get('/admin/banners')->assertForbidden();
            $this->post('/admin/banners', ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        }
        $this->assertDatabaseCount('banners', 0);
    }
}
