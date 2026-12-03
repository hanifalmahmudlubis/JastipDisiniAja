<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class SellerApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Setting::bool('seller_registration_enabled', true);
    }

    public function rules(): array
    {
        $maxKb = Setting::int('upload_max_kb', 2048);

        return [
            'shop_name' => ['required', 'string', 'min:3', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'bio' => ['nullable', 'string', 'max:500'],
            'bank_name' => ['required', 'string', 'max:50'],
            'bank_account_no' => ['required', 'string', 'regex:/^[0-9]{6,20}$/'],
            'bank_account_name' => ['required', 'string', 'max:80'],
            'selfie' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            'id_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', "max:{$maxKb}"],
            'agree' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor HP harus nomor Indonesia, mis. 081234567890.',
            'bank_account_no.regex' => 'Nomor rekening hanya angka (6–20 digit).',
            'agree.accepted' => 'Centang persetujuan penyimpanan data untuk melanjutkan.',
        ];
    }

    /** Field profil yang boleh diisi user (tanpa file & status). */
    public function profileData(): array
    {
        return $this->safe()->only(['shop_name', 'phone', 'city_id', 'bio', 'bank_name', 'bank_account_no', 'bank_account_name']);
    }
}
