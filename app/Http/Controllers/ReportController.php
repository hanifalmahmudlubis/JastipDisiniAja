<?php

namespace App\Http\Controllers;

use App\Enums\ReportReason;
use App\Models\Setting;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pengguna melaporkan trip/produk/ulasan/user/pesan (PRD §5.11).
 */
class ReportController extends Controller
{
    public function store(Request $request, ReportService $reports): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ReportService::TYPES))],
            'id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'description' => ['nullable', 'required_if:reason,other', 'string', 'max:1000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.Setting::int('upload_max_kb', 2048)],
        ], [], ['reason' => 'alasan', 'description' => 'penjelasan', 'evidence' => 'bukti']);

        $target = $reports->resolveTarget($data['type'], (int) $data['id']);
        $reports->create($request->user(), $target, ReportReason::from($data['reason']), $data['description'] ?? null, $request->file('evidence'));

        return back()->with('success', 'Laporan terkirim. Admin akan meninjaunya — identitasmu tidak ditampilkan ke pihak yang dilaporkan.');
    }
}
