<?php

declare(strict_types=1);

namespace App\Channels;

use App\Enums\NotificationChannel;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class EmailChannel extends StubChannel
{
    public function key(): NotificationChannel
    {
        return NotificationChannel::Email;
    }

    protected function transmit(Notification $notification): void
    {
        Log::info('[email] Уведомление отправлено', [
            'notification_id' => $notification->id,
            'user_id' => $notification->user_id,
            'message' => $notification->message,
        ]);
    }
}
