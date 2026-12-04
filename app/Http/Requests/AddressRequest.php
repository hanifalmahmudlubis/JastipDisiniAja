<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // kepemilikan dicek AddressPolicy di controller
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:30'],
            'recipient_name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'province' => ['required', 'string', 'max:100'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'digits:5'],
            'full_address' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor HP harus nomor Indonesia, mis. 081234567890.',
            'postal_code.digits' => 'Kode pos harus 5 angka.',
        ];
    }
}
