<?php

namespace Tests\Feature\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\Setting;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CitySeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_city_seeder_loads_regencies_with_readable_names(): void
    {
        $this->seed(CitySeeder::class);

        $this->assertGreaterThanOrEqual(500, City::count());
        $this->assertGreaterThanOrEqual(34, City::distinct()->count('province_code'));

        // Dataset memakai kode wilayah BPS (Medan = 1275).
        $medan = City::where('code', '12.75')->sole();
        $this->assertSame('Kota Medan', $medan->name);
        $this->assertSame('kota', $medan->type);
        $this->assertSame('Sumatera Utara', $medan->province_name);

        $this->assertSame('Kab. Deli Serdang', City::where('code', '12.12')->sole()->name);
        $this->assertSame('DKI Jakarta', City::where('province_code', '31')->first()->province_name);
    }

    public function test_city_seeder_is_idempotent(): void
    {
        $this->seed(CitySeeder::class);
        $count = City::count();
        $this->seed(CitySeeder::class);

        $this->assertSame($count, City::count());
    }

    public function test_category_seeder_marks_restricted_categories(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertSame(3, Category::where('is_restricted', true)->count());
        $this->assertTrue(Category::where('slug', 'fashion')->exists());
    }

    public function test_setting_seeder_sets_design_defaults(): void
    {
        $this->seed(SettingSeeder::class);

        $this->assertSame(24, Setting::int('payment_due_hours'));
        $this->assertSame(7, Setting::int('auto_confirm_shipped_days'));
        $this->assertSame(2, Setting::int('complaint_window_days'));
        $this->assertSame(2048, Setting::int('upload_max_kb'));
        $this->assertTrue(Setting::bool('seller_registration_enabled'));
    }
}
