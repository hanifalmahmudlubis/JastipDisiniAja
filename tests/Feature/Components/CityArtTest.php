<?php

namespace Tests\Feature\Components;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Ilustrasi kota di kartu jastip (DESIGN.md revisi 7). */
class CityArtTest extends TestCase
{
    public function test_each_city_gets_its_landmark(): void
    {
        $cases = [
            'Kota Bandung' => 'Gedung Sate',
            'Kota Jakarta Selatan' => 'Monas',
            'Kota Yogyakarta' => 'Tugu Jogja',
            'Kota Denpasar' => 'Candi bentar',
            'Kota Medan' => 'Istana Maimun',
            'Kota Surabaya' => 'Tugu Pahlawan',
            'Kota Kendari' => 'Koper &amp; pesawat',
        ];

        foreach ($cases as $city => $landmark) {
            $html = Blade::render('<x-city-art :city="$city" />', ['city' => $city]);
            $this->assertStringContainsString($landmark, $html, $city);
            $this->assertStringContainsString('role="img"', $html);
        }

        $this->assertStringContainsString('aria-label="Ilustrasi Bandung (Gedung Sate)"', Blade::render('<x-city-art city="Kota Bandung" />'));
    }
}
