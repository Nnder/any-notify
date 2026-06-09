<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\NotificationChannel;
use InvalidArgumentException;

class UnsupportedChannelException extends InvalidArgumentException
{
    public static function for(NotificationChannel $channel): self
    {
        return new self("Канал [{$channel->value}] не зарегистрирован.");
    }
}
