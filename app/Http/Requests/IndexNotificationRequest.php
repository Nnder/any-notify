<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class IndexNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'nullable', new Enum(NotificationStatus::class)],
            'channel' => ['sometimes', 'nullable', new Enum(NotificationChannel::class)],
        ];
    }

    public function status(): ?NotificationStatus
    {
        $value = $this->validated('status');

        return $value !== null ? NotificationStatus::from((string) $value) : null;
    }

    public function channel(): ?NotificationChannel
    {
        $value = $this->validated('channel');

        return $value !== null ? NotificationChannel::from((string) $value) : null;
    }
}
