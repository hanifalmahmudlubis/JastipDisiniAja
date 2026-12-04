<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengaturan platform (PRD §5.12). Hanya key yang benar-benar dibaca aplikasi yang ditampilkan.
 */
class SettingController extends Controller
{
    /** key => [label, tipe, min, max, satuan/hint] */
    public const FIELDS = [
        'payment_due_hours' => ['Batas waktu bayar', 'int', 1, 168, 'jam setelah checkout'],
        'auto_confirm_shipped_days' => ['Auto diterima setelah dikirim', 'int', 1, 60, 'hari'],
        'complaint_window_days' => ['Batas komplain setelah diterima', 'int', 1, 30, 'hari, lalu pesanan otomatis selesai'],
        'refund_auto_confirm_days' => ['Auto konfirmasi refund', 'int', 1, 30, 'hari setelah bukti refund diunggah'],
        'review_window_days' => ['Batas memberi ulasan', 'int', 1, 365, 'hari setelah selesai'],
        'review_edit_days' => ['Batas mengubah ulasan', 'int', 0, 90, 'hari'],
        'upload_max_kb' => ['Ukuran maksimal upload', 'int', 256, 10240, 'KB per file'],
        'chat_rate_per_minute' => ['Batas kirim chat', 'int', 5, 120, 'pesan per menit per user'],
        'seller_registration_enabled' => ['Pendaftaran penjual dibuka', 'bool', null, null, 'Matikan untuk menutup pengajuan penjual baru'],
        'mail_notifications' => ['Kirim notifikasi ke email', 'bool', null, null, 'Salinan notifikasi in-app dikirim ke email user (butuh MAIL_* di .env)'],
        'maintenance_mode' => ['Mode maintenance', 'bool', null, null, 'Selain admin melihat halaman pemeliharaan; login tetap bisa'],
    ];

    public function edit(): View
    {
        $values = collect(self::FIELDS)->map(fn ($field, $key) => $this->current($key));

        return view('admin.settings', ['fields' => self::FIELDS, 'values' => $values]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $rules = [];
        $attributes = [];
        foreach (self::FIELDS as $key => [$label, $type, $min, $max]) {
            $rules[$key] = $type === 'bool' ? ['nullable', 'boolean'] : ['required', 'integer', "min:{$min}", "max:{$max}"];
            $attributes[$key] = strtolower($label);
        }
        $data = $request->validate($rules, [], $attributes);

        $old = [];
        $new = [];
        foreach (self::FIELDS as $key => [, $type]) {
            $value = $type === 'bool' ? (int) $request->boolean($key) : (int) $data[$key];
            $current = (int) $this->current($key);
            if ($current !== $value) {
                $old[$key] = $current;
                $new[$key] = $value;
                Setting::put($key, $value);
            }
        }

        if ($new) {
            $audit->log('settings.updated', null, $old, $new);
        }

        return back()->with('success', $new ? 'Pengaturan disimpan.' : 'Tidak ada perubahan.');
    }

    /** Nilai efektif: yang tersimpan, atau default seeder bila belum pernah diubah. */
    private function current(string $key): int|bool
    {
        $default = SettingSeeder::DEFAULTS[$key] ?? 0;

        return self::FIELDS[$key][1] === 'bool' ? Setting::bool($key, (bool) $default) : Setting::int($key, (int) $default);
    }
}
