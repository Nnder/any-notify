<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_создаёт_уведомление_и_ставит_доставку_в_очередь(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Привет',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', NotificationStatus::Processing->value)
            ->assertJsonPath('data.channel', 'email')
            ->assertJsonPath('data.attempts', 0);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Привет',
            'status' => NotificationStatus::Processing->value,
        ]);

        Queue::assertPushed(SendNotificationJob::class);
    }

    public function test_валидация_отклоняет_слишком_длинное_сообщение(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => str_repeat('a', 501),
        ])->assertUnprocessable()->assertJsonValidationErrorFor('message');
    }

    public function test_валидация_отклоняет_неизвестный_канал(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'channel' => 'sms',
            'message' => 'Привет',
        ])->assertUnprocessable()->assertJsonValidationErrorFor('channel');
    }

    public function test_валидация_требует_существующего_пользователя(): void
    {
        $this->postJson('/api/notifications', [
            'user_id' => 9999,
            'channel' => 'email',
            'message' => 'Привет',
        ])->assertUnprocessable()->assertJsonValidationErrorFor('user_id');
    }

    public function test_возвращает_статус_уведомления(): void
    {
        $notification = Notification::factory()->status(NotificationStatus::Sent)->create();

        $this->getJson("/api/notifications/{$notification->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $notification->id)
            ->assertJsonPath('data.status', NotificationStatus::Sent->value);
    }

    public function test_история_фильтрует_по_статусу_и_каналу(): void
    {
        $user = User::factory()->create();

        Notification::factory()->for($user)->channel(NotificationChannel::Email)->status(NotificationStatus::Sent)->create();
        Notification::factory()->for($user)->channel(NotificationChannel::Email)->status(NotificationStatus::Error)->create();
        Notification::factory()->for($user)->channel(NotificationChannel::Telegram)->status(NotificationStatus::Sent)->create();

        $this->getJson("/api/users/{$user->id}/notifications?status=error")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', NotificationStatus::Error->value);

        $this->getJson("/api/users/{$user->id}/notifications?channel=telegram")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.channel', 'telegram');

        $this->getJson("/api/users/{$user->id}/notifications")
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_история_отклоняет_неверный_фильтр(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/users/{$user->id}/notifications?status=unknown")
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('status');
    }
}
