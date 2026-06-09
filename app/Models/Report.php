<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $period_from
 * @property Carbon $period_to
 * @property ReportStatus $status
 * @property string|null $file_path
 * @property string|null $error
 */
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'period_from',
        'period_to',
        'status',
        'file_path',
        'error',
    ];

    protected $casts = [
        'period_from' => 'date',
        'period_to' => 'date',
        'status' => ReportStatus::class,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReady(): bool
    {
        return $this->status === ReportStatus::Ready && $this->file_path !== null;
    }
}
