<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreNotificationRequest extends FormRequest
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
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'channel' => ['required', new Enum(NotificationChannel::class)],
            'message' => ['required', 'string', 'max:500'],
        ];
    }

    public function channel(): NotificationChannel
    {
        return NotificationChannel::from((string) $this->validated('channel'));
    }
}
