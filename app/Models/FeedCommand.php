<?php

namespace App\Models;

use App\Enums\FeedCommandStatus;
use App\Enums\FeedSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FeedCommand extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'pond_id',
        'feeding_schedule_id',
        'requested_by',
        'source',
        'amount_grams',
        'status',
        'dedupe_key',
        'error_message',
        'queued_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => FeedCommandStatus::class,
            'source' => FeedSource::class,
            'amount_grams' => 'decimal:2',
            'queued_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<Pond, $this>
     */
    public function pond(): BelongsTo
    {
        return $this->belongsTo(Pond::class);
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
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return HasOne<FeedingLog, $this>
     */
    public function log(): HasOne
    {
        return $this->hasOne(FeedingLog::class);
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', FeedCommandStatus::Pending);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isPeternak()) {
            $query->whereHas('pond.farm', fn (Builder $farm) => $farm->where('owner_id', $user->id));

            return;
        }

        $query->whereHas('device', fn (Builder $device) => $device->where('technician_id', $user->id));
    }
}
