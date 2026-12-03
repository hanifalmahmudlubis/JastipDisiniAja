<?php

namespace App\Http\Requests\Seller;

use App\Models\Setting;
use App\Services\ProductService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Field produk (PRD §5.4). Harga & fee = integer rupiah, tidak pernah desimal.
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi di controller via ProductPolicy
    }

    public function rules(): array
    {
        $maxKb = Setting::int('upload_max_kb', 2048);

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'estimated_price' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'jastip_fee' => ['required', 'integer', 'min:0', 'max:100000000'],
            'quota' => ['required', 'integer', 'min:1', 'max:10000'],
            'weight_gram' => ['required', 'integer', 'min:0', 'max:100000'],
            'variants' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'images' => ['nullable', 'array', 'max:'.ProductService::MAX_IMAGES],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'images.max' => 'Maksimal :max foto per produk.',
            'estimated_price.integer' => 'Estimasi harga harus angka bulat rupiah, tanpa koma.',
            'jastip_fee.integer' => 'Fee jastip harus angka bulat rupiah, tanpa koma.',
        ];
    }

    public function productData(): array
    {
        return $this->safe()->except(['images', 'remove_image_ids']);
    }
}
