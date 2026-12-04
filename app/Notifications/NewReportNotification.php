<?php

namespace App\Notifications;

use App\Models\Report;

class NewReportNotification extends AppNotification
{
    public function __construct(public Report $report) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Laporan baru',
            'body' => "Alasan: {$this->report->reason->label()}. Perlu ditinjau.",
            'url' => route('admin.reports.show', $this->report),
            'icon' => 'flag',
        ];
    }
}
