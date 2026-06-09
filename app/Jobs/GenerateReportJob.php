<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Reports\ReportBuilder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateReportJob implements ShouldQueue
{
    use Queueable;

    private const DISK = 'local';

    public function __construct(
        public readonly Report $report,
    ) {}

    public function handle(ReportBuilder $builder): void
    {
        $this->report->update(['status' => ReportStatus::Processing]);

        $data = $builder->build($this->report);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $disk = Storage::disk(self::DISK);
        $finalPath = $this->finalPath();
        $tempPath = $this->tempPath();

        $disk->put($tempPath, $json);
        $disk->delete($finalPath);
        $disk->move($tempPath, $finalPath);

        $this->report->update([
            'status' => ReportStatus::Ready,
            'file_path' => $finalPath,
            'error' => null,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Storage::disk(self::DISK)->delete($this->tempPath());

        $this->report->update([
            'status' => ReportStatus::Failed,
            'error' => $exception->getMessage(),
        ]);
    }

    private function finalPath(): string
    {
        return "reports/report_{$this->report->id}.json";
    }

    private function tempPath(): string
    {
        return "reports/.tmp_report_{$this->report->id}.json";
    }
}
