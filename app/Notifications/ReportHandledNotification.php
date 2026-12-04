<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Models\Report;

class ReportHandledNotification extends AppNotification
{
    public function __construct(public Report $report) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => $this->report->status === ReportStatus::Resolved ? 'Laporanmu sudah ditindak' : 'Laporanmu sudah ditinjau',
            'body' => $this->report->resolution_note ?: 'Terima kasih sudah membantu menjaga JastipKu tetap aman.',
            'url' => route('notifications.index'),
            'icon' => 'flag',
        ];
    }
}
