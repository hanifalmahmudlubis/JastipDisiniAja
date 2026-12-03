<?php

namespace App\Http\Requests\Seller;

use App\Enums\ShippingMethod;
use App\Models\Setting;
use App\Models\Trip;
use App\Services\TripService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aturan field trip (PRD §5.3). Waktu tutup order diisi dalam WIB lalu disimpan UTC.
 */
class TripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi di controller via TripPolicy
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('close_order_at');
        if (is_string($value) && $value !== '') {
            try {
                $local = Carbon::parse($value, config('app.display_timezone'));
                $this->merge(['close_order_at' => $local->utc()->format('Y-m-d H:i:s')]);
            } catch (\Throwable) {
                // biarkan validasi `date` yang menolak
            }
        }
    }

    /** Trip yang sedang diubah & sudah punya order: kota/tanggal/metode terkunci (desain §5.7). */
    private function lockedTrip(): ?Trip
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && $trip->orders()->exists() ? $trip : null;
    }

    public function rules(): array
    {
        $maxKb = Setting::int('upload_max_kb', 2048);
        $sellerId = $this->user()->id;

        if ($this->lockedTrip()) {
            // Nilai terkunci dikirim ulang apa adanya dan diabaikan service; cukup pastikan formatnya wajar.
            return [
                'title' => ['required', 'string', 'min:5', 'max:120'],
                'origin_city_id' => ['nullable', 'integer'],
                'destination_city_id' => ['nullable', 'integer'],
                'depart_date' => ['nullable', 'date'],
                'return_date' => ['nullable', 'date'],
                'estimated_arrival_date' => ['nullable', 'date'],
                'close_order_at' => ['required', 'date'],
                'quota_orders' => ['nullable', 'integer'],
                'quota_weight_gram' => ['nullable', 'integer'],
                'shipping_methods' => ['nullable', 'array'],
                'shipping_methods.*' => ['string'],
                'pickup_point_ids' => ['nullable', 'array'],
                'pickup_point_ids.*' => ['integer'],
                'fee_policy' => ['required', 'string', 'min:5', 'max:500'],
                'description' => ['required', 'string', 'min:10', 'max:5000'],
                'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            ];
        }

        return [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'origin_city_id' => ['required', 'integer', 'exists:cities,id'],
            'destination_city_id' => ['required', 'integer', 'exists:cities,id'],
            'depart_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['required', 'date', 'after_or_equal:depart_date'],
            'close_order_at' => ['required', 'date', 'after:now'],
            'estimated_arrival_date' => ['required', 'date', 'after_or_equal:return_date'],
            'quota_orders' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'quota_weight_gram' => ['nullable', 'integer', 'min:100', 'max:1000000'],
            'shipping_methods' => ['required', 'array', 'min:1'],
            'shipping_methods.*' => ['string', Rule::enum(ShippingMethod::class)],
            'pickup_point_ids' => [Rule::requiredIf(fn () => in_array('pickup', (array) $this->input('shipping_methods'), true)), 'array'],
            'pickup_point_ids.*' => ['integer', Rule::exists('pickup_points', 'id')->where('seller_id', $sellerId)->where('is_active', true)],
            'fee_policy' => ['required', 'string', 'min:5', 'max:500'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['close_order_at', 'depart_date'])) {
                return;
            }

            $closeAt = Carbon::parse($this->input('close_order_at'), 'UTC');
            $locked = $this->lockedTrip();

            if ($locked) {
                // Hanya perpanjangan yang diterapkan; validasi bila memang diperpanjang.
                if ($closeAt->format('Y-m-d H:i') === $locked->close_order_at->format('Y-m-d H:i') || $closeAt->lte($locked->close_order_at)) {
                    return;
                }
                if ($closeAt->isPast()) {
                    $validator->errors()->add('close_order_at', 'Waktu tutup order harus di masa depan.');
                }
                $departDate = $locked->depart_date;
            } else {
                $departDate = $this->input('depart_date');
            }

            // Tutup order paling lambat akhir hari keberangkatan (WIB).
            if ($closeAt->greaterThan(TripService::latestCloseFor($departDate))) {
                $validator->errors()->add('close_order_at', 'Waktu tutup order paling lambat di hari keberangkatan.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'pickup_point_ids.required' => 'Pilih minimal satu titik ambil untuk metode ambil di tempat.',
            'pickup_point_ids.*.exists' => 'Titik ambil tidak ditemukan atau bukan milikmu.',
            'close_order_at.after' => 'Waktu tutup order harus di masa depan.',
        ];
    }

    public function tripData(): array
    {
        return $this->safe()->except(['cover', 'pickup_point_ids', 'shipping_methods.*']);
    }
}
