<?php

namespace Tests\Feature\Services;

use App\Models\BannedWord;
use App\Models\Category;
use App\Models\Product;
use App\Services\ContentModeration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_banned_word_case_insensitive(): void
    {
        BannedWord::create(['word' => 'pistol']);

        $this->assertSame('pistol', app(ContentModeration::class)->check('Jual PISTOL air mainan'));
    }

    public function test_respects_word_boundaries(): void
    {
        BannedWord::create(['word' => 'pistol']);

        $this->assertNull(app(ContentModeration::class)->check('Kapistolan', 'Kaos polos'));
    }

    public function test_multi_word_banned_phrase(): void
    {
        BannedWord::create(['word' => 'obat keras']);

        $this->assertSame('obat keras', app(ContentModeration::class)->check('titip Obat  Keras dong'));
    }

    public function test_restricted_category_holds_product(): void
    {
        $category = Category::factory()->restricted()->create(['name' => 'Senjata']);
        $product = Product::factory()->make(['category_id' => $category->id, 'name' => 'Pisau lipat']);

        $this->assertStringContainsString('Senjata', app(ContentModeration::class)->holdReasonFor($product));
    }

    public function test_clean_product_is_not_held(): void
    {
        $product = Product::factory()->make(['name' => 'Brownies Amanda']);

        $this->assertNull(app(ContentModeration::class)->holdReasonFor($product));
    }
}
