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
        $this->assertStringContainsString('ocean-', $html);
    }

    public function test_status_badge_tolerates_unknown_status(): void
    {
        $html = Blade::render('<x-status-badge status="aneh"/>');

        $this->assertStringContainsString('aneh', $html);
        $this->assertStringContainsString('ink-', $html);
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

    public function test_button_variants_are_solid_and_calm(): void
    {
        $primary = Blade::render('<x-button>Simpan</x-button>');
        $this->assertStringContainsString('bg-ocean-600', $primary);
        $this->assertStringNotContainsString('bg-gradient', $primary);
        $this->assertStringNotContainsString('translate-y', $primary);
        $this->assertStringContainsString('h-11', $primary);
        $this->assertStringContainsString('bg-sun-400', Blade::render('<x-button variant="accent">Ikuti</x-button>'));
        $this->assertStringContainsString('bg-bloom-700', Blade::render('<x-button variant="danger">Hapus</x-button>'));
    }

    public function test_pages_are_calm_without_floating_decoration(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('animate-float', $html);
        $this->assertStringNotContainsString('animate-gradient-x', $html);
        $this->assertStringNotContainsString('class="blob', $html);
    }

    public function test_reduced_motion_is_respected_in_css(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }

    public function test_icon_without_label_is_hidden_from_screen_readers(): void
    {
        $this->assertStringContainsString('aria-hidden="true"', Blade::render('<x-icon name="home"/>'));
        $this->assertStringContainsString('aria-label="Beranda"', Blade::render('<x-icon name="home" label="Beranda"/>'));
    }

    public function test_home_page_uses_app_layout(): void
    {
        $this->get('/')->assertOk()->assertSee('jastipku')->assertSee('family=Bricolage+Grotesque', false);
    }

    public function test_seller_layout_has_seller_menu(): void
    {
        $this->actingAs(User::factory()->seller()->create())
            ->get('/seller')
            ->assertOk()
            ->assertSee('Buat Jastip Baru')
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

    /** DESIGN.md revisi 4 Des 2026: hanya tiga warna (ocean, sun, bloom) + netral ink. */
    public function test_views_only_use_the_three_color_palette(): void
    {
        $other = 'teal|cyan|sky|indigo|emerald|green|blue|violet|fuchsia|rose|pink|red|purple|amber|orange|yellow|lime|stone|slate|gray|zinc|neutral';
        $pattern = '/\b(?:bg|text|ring|border|from|to|via|fill|stroke|divide|placeholder|outline)-(?:'.$other.')-\d{2,3}\b/';
        $offenders = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if ($file->isFile() && preg_match_all($pattern, file_get_contents($file->getPathname()), $m)) {
                $offenders[] = $file->getFilename().': '.implode(', ', array_unique($m[0]));
            }
        }

        $this->assertSame([], $offenders, 'Pakai ocean/sun/bloom/ink saja');
    }
}
