<?php

declare(strict_types=1);

namespace App\Channels\Contracts;

use App\Enums\NotificationChannel;
use App\Exceptions\ChannelDeliveryException;
use App\Models\Notification;

interface Channel
{
    public function key(): NotificationChannel;

    /**
     * @throws ChannelDeliveryException
     */
    public function send(Notification $notification): void;
}
