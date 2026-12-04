<?php

namespace App\Services;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Models\Message;
use App\Models\Product;
use App\Models\Report;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\NewReportNotification;
use App\Notifications\ReportHandledNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/**
 * Laporan konten/user (PRD §5.11): target trip/produk/ulasan/user/pesan + alasan + bukti.
 */
class ReportService
{
    /** Tipe yang boleh dilaporkan → model. */
    public const TYPES = [
        'trip' => Trip::class,
        'product' => Product::class,
        'review' => Review::class,
        'user' => User::class,
        'message' => Message::class,
    ];

    public function __construct(private AuditLogger $audit) {}

    public function resolveTarget(string $type, int $id): Model
    {
        $class = self::TYPES[$type] ?? abort(404);

        return $class::query()->findOrFail($id);
    }

    public function create(User $reporter, Model $target, ReportReason $reason, ?string $description, ?UploadedFile $evidence = null): Report
    {
        $this->assertCanReport($reporter, $target);

        $duplicate = Report::query()->where('reporter_id', $reporter->id)
            ->where('reportable_type', $target->getMorphClass())->where('reportable_id', $target->getKey())
            ->whereIn('status', [ReportStatus::Open, ReportStatus::Reviewing])->exists();
        if ($duplicate) {
            throw new DomainRuleException('Kamu sudah melaporkan ini dan laporannya masih diproses admin.');
        }

        $report = new Report(['reason' => $reason, 'description' => $description]);
        $report->forceFill([
            'reporter_id' => $reporter->id,
            'reportable_type' => $target->getMorphClass(),
            'reportable_id' => $target->getKey(),
            'evidence_path' => $evidence?->store("reports/{$reporter->id}", 'local'),
            'status' => ReportStatus::Open,
        ])->save();

        Notification::send(User::query()->where('role', UserRole::Admin)->get(), new NewReportNotification($report));

        return $report;
    }

    public function handle(Report $report, User $admin, ReportStatus $status, ?string $note): void
    {
        $old = ['status' => $report->status];
        $report->forceFill([
            'status' => $status,
            'resolution_note' => $note,
            'handled_by' => $admin->id,
            'handled_at' => now(),
        ])->save();

        $this->audit->log('report.'.$status->value, $report, $old, ['status' => $status, 'note' => $note], $admin);

        if (in_array($status, [ReportStatus::Resolved, ReportStatus::Rejected], true)) {
            $report->reporter?->notify(new ReportHandledNotification($report));
        }
    }

    private function assertCanReport(User $reporter, Model $target): void
    {
        $own = match (true) {
            $target instanceof User => $target->is($reporter),
            $target instanceof Trip => $target->seller_id === $reporter->id,
            $target instanceof Product => $target->trip?->seller_id === $reporter->id,
            $target instanceof Review => $target->buyer_id === $reporter->id,
            $target instanceof Message => $target->sender_id === $reporter->id,
            default => false,
        };
        if ($own) {
            throw new DomainRuleException('Kamu tidak bisa melaporkan milikmu sendiri.');
        }

        // Pesan hanya bisa dilaporkan oleh peserta percakapan (cegah menebak id pesan orang lain).
        if ($target instanceof Message && ! $target->conversation?->hasParticipant($reporter)) {
            abort(404);
        }
    }
}
