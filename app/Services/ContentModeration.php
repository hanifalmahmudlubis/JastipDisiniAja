<?php

namespace App\Services;

use App\Models\BannedWord;
use App\Models\Category;
use App\Models\Product;

/**
 * Menahan konten berisi kata/kategori terlarang untuk direview admin (PRD §5.4, §5.12).
 */
class ContentModeration
{
    /** @var list<string>|null */
    private ?array $words = null;

    /** Kata terlarang pertama yang muncul (utuh, tidak peka huruf besar), atau null. */
    public function check(?string ...$texts): ?string
    {
        $haystack = mb_strtolower(preg_replace('/\s+/u', ' ', implode(' ', array_filter($texts))));

        foreach ($this->words() as $word) {
            $pattern = '/(?<![\p{L}\p{N}])'.str_replace(' ', '\s+', preg_quote($word, '/')).'(?![\p{L}\p{N}])/u';
            if (preg_match($pattern, $haystack)) {
                return $word;
            }
        }

        return null;
    }

    public function holdReasonFor(Product $product): ?string
    {
        $category = $product->relationLoaded('category') ? $product->category : Category::find($product->category_id);

        if ($category?->is_restricted) {
            return "Kategori \"{$category->name}\" termasuk barang terbatas dan perlu ditinjau admin.";
        }

        $word = $this->check($product->name, $product->description, $product->note);

        return $word ? "Mengandung kata terlarang \"{$word}\"." : null;
    }

    /** @return list<string> */
    private function words(): array
    {
        return $this->words ??= BannedWord::query()
            ->pluck('word')
            ->map(fn (string $w) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $w))))
            ->filter()
            ->all();
    }
}
