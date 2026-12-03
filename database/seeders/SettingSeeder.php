<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Nilai default pengaturan (desain §5.6). Tidak menimpa nilai yang sudah diubah admin.
 */
class SettingSeeder extends Seeder
{
    public const DEFAULTS = [
        'payment_due_hours' => 24,
        'auto_confirm_shipped_days' => 7,
        'complaint_window_days' => 2,
        'pickup_deadline_days' => 7,
        'refund_auto_confirm_days' => 3,
        'seller_unresponsive_days' => 3,
        'review_window_days' => 30,
        'review_edit_days' => 7,
        'upload_max_kb' => 2048,
        'seller_registration_enabled' => 1,
        'email_verification_enabled' => 0,
        'mail_notifications' => 0,
        'maintenance_mode' => 0,
        'chat_rate_per_minute' => 30,
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            if (! Setting::query()->whereKey($key)->exists()) {
                Setting::put($key, $value);
            }
        }
    }
}
