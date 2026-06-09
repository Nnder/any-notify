<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property NotificationChannel $channel
 * @property string $message
 * @property NotificationStatus $status
 * @property int $attempts
 * @property string|null $last_error
 */
class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'channel',
        'message',
        'status',
        'attempts',
        'last_error',
    ];

    protected $casts = [
        'channel' => NotificationChannel::class,
        'status' => NotificationStatus::class,
        'attempts' => 'integer',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function markSent(): void
    {
        $this->forceFill([
            'status' => NotificationStatus::Sent,
            'last_error' => null,
        ])->save();
    }

    public function markFailed(string $reason): void
    {
        $this->forceFill([
            'status' => NotificationStatus::Error,
            'last_error' => $reason,
        ])->save();
    }

    /**
     * @param  Builder<Notification>  $query
     */
    public function scopeStatus(Builder $query, ?NotificationStatus $status): void
    {
        $query->when($status, fn (Builder $q) => $q->where('status', $status));
    }

    /**
     * @param  Builder<Notification>  $query
     */
    public function scopeChannel(Builder $query, ?NotificationChannel $channel): void
    {
        $query->when($channel, fn (Builder $q) => $q->where('channel', $channel));
    }
}
