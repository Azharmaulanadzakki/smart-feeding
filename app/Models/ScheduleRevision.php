<?php

namespace App\Models;

use App\Enums\ScheduleAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'feeding_schedule_id',
        'changed_by',
        'action',
        'before_state',
        'after_state',
    ];

    protected function casts(): array
    {
        return [
            'action' => ScheduleAction::class,
            'before_state' => 'array',
            'after_state' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FeedingSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(FeedingSchedule::class, 'feeding_schedule_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
