<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Channels\ChannelManager;
use App\Exceptions\UnsupportedChannelException;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Notification $notification,
    ) {}

    public function tries(): int
    {
        return (int) config('notifications.max_attempts', 3);
    }

    public function backoff(): int
    {
        return (int) config('notifications.retry_backoff', 10);
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping((string) $this->notification->id)];
    }

    public function handle(ChannelManager $channels): void
    {
        $this->notification->increment('attempts');

        try {
            $channel = $channels->get($this->notification->channel);
        } catch (UnsupportedChannelException $e) {
            $this->fail($e);

            return;
        }

        $channel->send($this->notification);

        $this->notification->markSent();
    }

    public function failed(Throwable $exception): void
    {
        $this->notification->markFailed($exception->getMessage());
    }
}
