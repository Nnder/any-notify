<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function store(StoreReportRequest $request, User $user): JsonResponse
    {
        $report = $this->reports->request(
            userId: $user->id,
            from: $request->periodFrom(),
            to: $request->periodTo(),
        );

        return ReportResource::make($report)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Report $report): ReportResource
    {
        return ReportResource::make($report);
    }

    public function download(Report $report): StreamedResponse|JsonResponse
    {
        if (! $report->isReady()) {
            return response()->json(
                ['message' => 'Отчёт ещё не готов.', 'status' => $report->status->value],
                Response::HTTP_CONFLICT,
            );
        }

        return Storage::disk('local')->download(
            (string) $report->file_path,
            "report_{$report->id}.json",
        );
    }
}
