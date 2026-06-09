<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'channel' => fake()->randomElement(NotificationChannel::cases()),
            'message' => fake()->sentence(),
            'status' => NotificationStatus::Processing,
            'attempts' => 0,
            'last_error' => null,
        ];
    }

    public function channel(NotificationChannel $channel): static
    {
        return $this->state(fn () => ['channel' => $channel]);
    }

    public function status(NotificationStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
