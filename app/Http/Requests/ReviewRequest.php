<?php

namespace App\Http\Requests;

use App\Enums\FulfillmentMethod;
use App\Models\Setting;
use App\Services\ReviewService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ReviewPolicy di controller
    }

    public function rules(): array
    {
        $maxKb = Setting::int('upload_max_kb', 2048);
        $order = $this->route('order');

        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'rating_accuracy' => ['nullable', 'integer', 'between:1,5'],
            'rating_communication' => ['nullable', 'integer', 'between:1,5'],
            'rating_timeliness' => ['nullable', 'integer', 'between:1,5'],
            // Pengemasan hanya untuk pesanan yang dikirim.
            'rating_packaging' => [$order?->fulfillment_method === FulfillmentMethod::Delivery ? 'nullable' : 'prohibited', 'integer', 'between:1,5'],
            // Wajib teks bila bintang ≤ 2 agar penjual tahu masalahnya.
            'comment' => ['nullable', 'required_if:rating,1,2', 'string', 'max:1000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => [Rule::in(ReviewService::TAGS)],
            'is_anonymous' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }

    public function messages(): array
    {
        return [
            'comment.required_if' => 'Ceritakan masalahnya ya, ulasan bintang 1–2 wajib disertai teks.',
            'photos.max' => 'Maksimal 3 foto.',
        ];
    }

    public function attributes(): array
    {
        return ['rating' => 'bintang', 'comment' => 'ulasan', 'photos' => 'foto'];
    }

    public function reviewData(): array
    {
        $data = $this->safe()->except(['photos']);
        $data['is_anonymous'] = $this->boolean('is_anonymous');
        $data['tags'] = array_values($data['tags'] ?? []);

        return $data;
    }
}
