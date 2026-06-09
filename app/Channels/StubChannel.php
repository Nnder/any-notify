<?php

declare(strict_types=1);

namespace App\Channels;

use App\Channels\Contracts\Channel;
use App\Exceptions\ChannelDeliveryException;
use App\Models\Notification;

abstract class StubChannel implements Channel
{
    final public function send(Notification $notification): void
    {
        $this->maybeFail();
        $this->transmit($notification);
    }

    abstract protected function transmit(Notification $notification): void;

    /**
     * @throws ChannelDeliveryException
     */
    private function maybeFail(): void
    {
        $rate = (float) config("notifications.failure_rate.{$this->key()->value}", 0.0);

        if ($rate > 0.0 && (mt_rand() / mt_getrandmax()) < $rate) {
            throw new ChannelDeliveryException(
                sprintf('Канал [%s]: имитация сбоя доставки.', $this->key()->value)
            );
        }
    }
}
