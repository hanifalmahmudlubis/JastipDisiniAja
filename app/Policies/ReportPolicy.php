<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /** Bukti laporan: hanya pelapor dan admin. */
    public function viewEvidence(User $user, Report $report): bool
    {
        return $user->isAdmin() || $report->reporter_id === $user->id;
    }
}
