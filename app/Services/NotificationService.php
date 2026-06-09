<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;

class NotificationService
{
    public function create(int $userId, NotificationChannel $channel, string $message): Notification
    {
        $notification = Notification::create([
            'user_id' => $userId,
            'channel' => $channel,
            'message' => $message,
            'status' => NotificationStatus::Processing,
            'attempts' => 0,
        ]);

        SendNotificationJob::dispatch($notification);

        return $notification;
    }
}
