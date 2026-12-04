<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Product;
use App\Models\Report;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Penanganan laporan oleh admin (PRD §5.11–5.12).
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = in_array($status, array_column(ReportStatus::cases(), 'value'), true) ? $status : null;

        return view('admin.reports.index', [
            'reports' => Report::query()->with(['reporter:id,name'])
                ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->whereIn('status', [ReportStatus::Open, ReportStatus::Reviewing]))
                ->oldest('id')->paginate(25)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Report $report): View
    {
        $report->load(['reporter:id,name,email', 'handler:id,name']);
        $target = $report->reportable()->withoutGlobalScopes()->first();

        return view('admin.reports.show', [
            'report' => $report,
            'target' => $target,
            'targetLink' => $this->linkFor($target),
            'targetLabel' => $this->labelFor($target),
            'others' => Report::query()->where('reportable_type', $report->reportable_type)->where('reportable_id', $report->reportable_id)
                ->whereKeyNot($report->id)->count(),
        ]);
    }

    public function update(Request $request, Report $report, ReportService $reports): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([ReportStatus::Reviewing->value, ReportStatus::Resolved->value, ReportStatus::Rejected->value])],
            'note' => ['nullable', 'required_unless:status,reviewing', 'string', 'max:1000'],
        ], [], ['note' => 'catatan']);

        $reports->handle($report, $request->user(), ReportStatus::from($data['status']), $data['note'] ?? null);

        return redirect()->route('admin.reports.index')->with('success', 'Laporan diperbarui.');
    }

    private function linkFor(mixed $target): ?string
    {
        return match (true) {
            $target instanceof Trip => route('trips.show', $target),
            $target instanceof Product => route('trips.product', [$target->trip_id, $target]),
            $target instanceof Review => route('admin.moderation.index', ['tab' => 'reviews', 'q' => mb_substr((string) $target->comment, 0, 30)]),
            $target instanceof User => route('admin.users.show', $target),
            $target instanceof Message => route('chat.show', $target->conversation_id),
            default => null,
        };
    }

    private function labelFor(mixed $target): string
    {
        return match (true) {
            $target instanceof Trip => "Trip: {$target->title}",
            $target instanceof Product => "Produk: {$target->name}",
            $target instanceof Review => "Ulasan {$target->rating}★ untuk {$target->seller?->name}",
            $target instanceof User => "User: {$target->name}",
            $target instanceof Message => 'Pesan chat dari '.($target->sender?->name ?? '-'),
            default => 'Konten sudah dihapus',
        };
    }
}
