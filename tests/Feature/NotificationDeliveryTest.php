<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Channels\ChannelManager;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Exceptions\ChannelDeliveryException;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_сервис_создаёт_уведомление_в_статусе_обработки_и_диспатчит_job(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $notification = app(NotificationService::class)->create(
            $user->id,
            NotificationChannel::Telegram,
            'Привет',
        );

        $this->assertSame(NotificationStatus::Processing, $notification->status);
        $this->assertSame(0, $notification->attempts);
        $this->assertDatabaseHas('notifications', ['id' => $notification->id]);

        Queue::assertPushed(SendNotificationJob::class, fn (SendNotificationJob $job) => $job->notification->is($notification));
    }

    public function test_job_доставляет_уведомление_и_переводит_в_статус_отправлено(): void
    {
        config()->set('notifications.failure_rate.email', 0);
        $notification = Notification::factory()->channel(NotificationChannel::Email)->create();

        (new SendNotificationJob($notification))->handle(app(ChannelManager::class));

        $notification->refresh();
        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertSame(1, $notification->attempts);
        $this->assertNull($notification->last_error);
    }

    public function test_job_бросает_исключение_при_сбое_канала_для_повторной_попытки(): void
    {
        config()->set('notifications.failure_rate.email', 1);
        $notification = Notification::factory()->channel(NotificationChannel::Email)->create();

        try {
            (new SendNotificationJob($notification))->handle(app(ChannelManager::class));
            $this->fail('Ожидалось ChannelDeliveryException');
        } catch (ChannelDeliveryException) {
        }

        $notification->refresh();
        $this->assertSame(1, $notification->attempts);
        $this->assertSame(NotificationStatus::Processing, $notification->status);
    }

    public function test_исчерпание_попыток_переводит_уведомление_в_ошибку(): void
    {
        $notification = Notification::factory()->create();

        (new SendNotificationJob($notification))->failed(new RuntimeException('канал недоступен'));

        $notification->refresh();
        $this->assertSame(NotificationStatus::Error, $notification->status);
        $this->assertSame('канал недоступен', $notification->last_error);
    }
}
