<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Channels\ChannelManager;
use App\Channels\EmailChannel;
use App\Channels\TelegramChannel;
use App\Enums\NotificationChannel;
use App\Exceptions\UnsupportedChannelException;
use PHPUnit\Framework\TestCase;

class ChannelManagerTest extends TestCase
{
    public function test_возвращает_зарегистрированный_канал_по_enum(): void
    {
        $manager = new ChannelManager([new EmailChannel, new TelegramChannel]);

        $this->assertInstanceOf(EmailChannel::class, $manager->get(NotificationChannel::Email));
        $this->assertInstanceOf(TelegramChannel::class, $manager->get(NotificationChannel::Telegram));
    }

    public function test_has_сообщает_о_наличии_канала(): void
    {
        $manager = new ChannelManager([new EmailChannel]);

        $this->assertTrue($manager->has(NotificationChannel::Email));
        $this->assertFalse($manager->has(NotificationChannel::Telegram));
    }

    public function test_бросает_исключение_для_незарегистрированного_канала(): void
    {
        $manager = new ChannelManager([new EmailChannel]);

        $this->expectException(UnsupportedChannelException::class);

        $manager->get(NotificationChannel::Telegram);
    }
}
