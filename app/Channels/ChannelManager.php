<?php

declare(strict_types=1);

namespace App\Channels;

use App\Channels\Contracts\Channel;
use App\Enums\NotificationChannel;
use App\Exceptions\UnsupportedChannelException;

class ChannelManager
{
    /** @var array<string, Channel> */
    private array $channels = [];

    /**
     * @param  iterable<Channel>  $channels
     */
    public function __construct(iterable $channels)
    {
        foreach ($channels as $channel) {
            $this->channels[$channel->key()->value] = $channel;
        }
    }

    /**
     * @throws UnsupportedChannelException
     */
    public function get(NotificationChannel $channel): Channel
    {
        return $this->channels[$channel->value]
            ?? throw UnsupportedChannelException::for($channel);
    }

    public function has(NotificationChannel $channel): bool
    {
        return isset($this->channels[$channel->value]);
    }
}
