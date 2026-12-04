<?php

namespace App\Http\Requests;

use App\Enums\FulfillmentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // aturan pemilik/trip dicek di controller & CheckoutService
    }

    public function rules(): array
    {
        $trip = $this->route('trip');

        return [
            'fulfillment_method' => ['required', Rule::enum(FulfillmentMethod::class)],
            'pickup_point_id' => [
                'required_if:fulfillment_method,pickup', 'nullable', 'integer',
                Rule::exists('trip_pickup_points', 'pickup_point_id')->where('trip_id', $trip->id),
            ],
            'address_id' => [
                'required_if:fulfillment_method,delivery', 'nullable', 'integer',
                Rule::exists('addresses', 'id')->where('user_id', $this->user()->id),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'pickup_point_id.required_if' => 'Pilih titik ambil.',
            'pickup_point_id.exists' => 'Titik ambil tidak tersedia untuk trip ini.',
            'address_id.required_if' => 'Pilih alamat pengiriman.',
            'address_id.exists' => 'Alamat tidak ditemukan di buku alamatmu.',
        ];
    }
}
