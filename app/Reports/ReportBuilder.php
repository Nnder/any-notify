<?php

declare(strict_types=1);

namespace App\Reports;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\Report;

class ReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(Report $report): array
    {
        $rows = Notification::query()
            ->where('user_id', $report->user_id)
            ->whereBetween('created_at', [
                $report->period_from->copy()->startOfDay(),
                $report->period_to->copy()->endOfDay(),
            ])
            ->selectRaw('channel')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as errors', [
                NotificationStatus::Error->value,
            ])
            ->groupBy('channel')
            ->get()
            ->keyBy('channel');

        $channels = [];
        $totalAll = 0;
        $errorsAll = 0;

        foreach (NotificationChannel::cases() as $channel) {
            $row = $rows->get($channel->value);
            $total = (int) ($row->total ?? 0);
            $errors = (int) ($row->errors ?? 0);

            $channels[$channel->value] = [
                'total' => $total,
                'errors' => $errors,
            ];

            $totalAll += $total;
            $errorsAll += $errors;
        }

        return [
            'user_id' => $report->user_id,
            'period' => [
                'from' => $report->period_from->toDateString(),
                'to' => $report->period_to->toDateString(),
            ],
            'generated_at' => now()->toIso8601String(),
            'channels' => $channels,
            'totals' => [
                'total' => $totalAll,
                'errors' => $errorsAll,
            ],
        ];
    }
}
