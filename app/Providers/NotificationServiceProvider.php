<?php

declare(strict_types=1);

namespace App\Providers;

use App\Channels\ChannelManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public const CHANNELS_TAG = 'notification.channels';

    public function register(): void
    {
        $this->app->tag(
            config('notifications.channels', []),
            self::CHANNELS_TAG,
        );

        $this->app->singleton(
            ChannelManager::class,
            fn (Application $app) => new ChannelManager($app->tagged(self::CHANNELS_TAG)),
        );
    }
}
