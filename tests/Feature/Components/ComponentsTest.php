<?php

namespace Tests\Feature\Components;

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_component_formats_rupiah_with_tabular_nums(): void
    {
        $html = Blade::render('<x-price :amount="85000"/>');

        $this->assertStringContainsString('Rp85.000', $html);
        $this->assertStringContainsString('tabular-nums', $html);
    }

    public function test_status_badge_renders_enum_label(): void
    {
        $html = Blade::render('<x-status-badge :status="$s"/>', ['s' => OrderStatus::Paid]);

        $this->assertStringContainsString('Dibayar', $html);
        $this->assertStringContainsString('green-700', $html);
    }

    public function test_status_badge_tolerates_unknown_status(): void
    {
        $html = Blade::render('<x-status-badge status="aneh"/>');

        $this->assertStringContainsString('aneh', $html);
        $this->assertStringContainsString('stone-', $html);
    }

    public function test_input_has_visible_label_and_described_error(): void
    {
        $html = Blade::render('<x-input name="email" label="Email" error="Email wajib diisi"/>');

        $this->assertStringContainsString('<label', $html);
        $this->assertStringContainsString('for="email"', $html);
        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertStringContainsString('id="email-error"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
    }

    public function test_button_variants_use_design_tokens(): void
    {
        $this->assertStringContainsString('bg-teal-700', Blade::render('<x-button>Simpan</x-button>'));
        $this->assertStringContainsString('bg-red-700', Blade::render('<x-button variant="danger">Hapus</x-button>'));
        $this->assertStringContainsString('h-11', Blade::render('<x-button>Simpan</x-button>'));
    }

    public function test_icon_without_label_is_hidden_from_screen_readers(): void
    {
        $this->assertStringContainsString('aria-hidden="true"', Blade::render('<x-icon name="home"/>'));
        $this->assertStringContainsString('aria-label="Beranda"', Blade::render('<x-icon name="home" label="Beranda"/>'));
    }

    public function test_home_page_uses_app_layout(): void
    {
        $this->get('/')->assertOk()->assertSee('JastipKu')->assertSee('family=Plus+Jakarta+Sans', false);
    }

    public function test_seller_layout_has_seller_menu(): void
    {
        $this->actingAs(User::factory()->seller()->create())
            ->get('/seller')
            ->assertOk()
            ->assertSee('Dashboard Penjual')
            ->assertSee('Titik Ambil');
    }

    public function test_admin_layout_has_admin_menu(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Verifikasi Penjual')
            ->assertSee('Integrasi');
    }
}
