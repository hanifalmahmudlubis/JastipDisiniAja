<?php

namespace Tests\Feature\Extras;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_page_is_friendly_indonesian(): void
    {
        $this->get('/trips/999999')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertSee('Kembali ke beranda');
    }

    public function test_403_shows_app_message_but_never_framework_english(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')
            ->assertForbidden()->assertSee('Akses ditolak')->assertDontSee('This action is unauthorized');

        Setting::put('seller_registration_enabled', 0);
        $this->get('/seller/apply')->assertForbidden()->assertSee('Pendaftaran penjual sedang ditutup.');
    }
}
