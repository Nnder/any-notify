<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\ReportStatus;
use App\Jobs\GenerateReportJob;
use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use App\Reports\ReportBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_запрашивает_генерацию_отчёта_и_диспатчит_job(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->postJson("/api/users/{$user->id}/reports", [
            'period_from' => '2026-05-01',
            'period_to' => '2026-06-01',
        ]);

        $response->assertCreated()->assertJsonPath('data.status', ReportStatus::Pending->value);

        $this->assertDatabaseHas('reports', [
            'user_id' => $user->id,
            'status' => ReportStatus::Pending->value,
        ]);

        Queue::assertPushed(GenerateReportJob::class);
    }

    public function test_валидация_отклоняет_конец_периода_раньше_начала(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/users/{$user->id}/reports", [
            'period_from' => '2026-06-01',
            'period_to' => '2026-05-01',
        ])->assertUnprocessable()->assertJsonValidationErrorFor('period_to');
    }

    public function test_генерация_считает_уведомления_и_ошибки_по_каналам(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        Notification::factory()->channel(NotificationChannel::Email)->status(NotificationStatus::Error)->create();

        Notification::factory()->for($user)->channel(NotificationChannel::Email)->status(NotificationStatus::Sent)->count(2)->create();
        Notification::factory()->for($user)->channel(NotificationChannel::Email)->status(NotificationStatus::Error)->create();
        Notification::factory()->for($user)->channel(NotificationChannel::Telegram)->status(NotificationStatus::Error)->create();

        $report = Report::factory()->for($user)->create([
            'period_from' => now()->subDay(),
            'period_to' => now()->addDay(),
        ]);

        (new GenerateReportJob($report))->handle(app(ReportBuilder::class));

        $report->refresh();
        $this->assertSame(ReportStatus::Ready, $report->status);
        $this->assertNotNull($report->file_path);
        Storage::disk('local')->assertExists($report->file_path);

        $data = json_decode((string) Storage::disk('local')->get($report->file_path), true);
        $this->assertSame(3, $data['channels']['email']['total']);
        $this->assertSame(1, $data['channels']['email']['errors']);
        $this->assertSame(1, $data['channels']['telegram']['total']);
        $this->assertSame(1, $data['channels']['telegram']['errors']);
        $this->assertSame(4, $data['totals']['total']);
        $this->assertSame(2, $data['totals']['errors']);
    }

    public function test_скачивание_недоступно_пока_отчёт_не_готов(): void
    {
        $report = Report::factory()->status(ReportStatus::Pending)->create();

        $this->getJson("/api/reports/{$report->id}/download")->assertStatus(409);
    }

    public function test_скачивание_готового_отчёта_отдаёт_файл(): void
    {
        Storage::fake('local');
        $report = Report::factory()->create([
            'period_from' => now()->subDay(),
            'period_to' => now()->addDay(),
        ]);

        (new GenerateReportJob($report))->handle(app(ReportBuilder::class));
        $report->refresh();

        $response = $this->get("/api/reports/{$report->id}/download");
        $response->assertOk();
        $this->assertStringContainsString('"totals"', $response->streamedContent());
    }

    public function test_падение_генерации_переводит_отчёт_в_статус_failed(): void
    {
        Storage::fake('local');
        $report = Report::factory()->create();

        $failingBuilder = new class extends ReportBuilder
        {
            public function build(Report $report): array
            {
                throw new RuntimeException('падение генерации');
            }
        };

        $job = new GenerateReportJob($report);

        try {
            $job->handle($failingBuilder);
            $this->fail('Ожидалось исключение генерации');
        } catch (RuntimeException) {
            $job->failed(new RuntimeException('падение генерации'));
        }

        $report->refresh();
        $this->assertSame(ReportStatus::Failed, $report->status);
        $this->assertSame('падение генерации', $report->error);
        $this->assertNull($report->file_path);
        Storage::disk('local')->assertMissing("reports/report_{$report->id}.json");
    }
}
