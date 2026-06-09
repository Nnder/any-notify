<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ReportStatus;
use App\Jobs\GenerateReportJob;
use App\Models\Report;
use Illuminate\Support\Carbon;

class ReportService
{
    public function request(int $userId, Carbon $from, Carbon $to): Report
    {
        $report = Report::create([
            'user_id' => $userId,
            'period_from' => $from,
            'period_to' => $to,
            'status' => ReportStatus::Pending,
        ]);

        GenerateReportJob::dispatch($report);

        return $report;
    }
}
