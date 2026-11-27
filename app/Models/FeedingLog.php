<?php

namespace App\Models;

use App\Enums\FeedingStatus;
use App\Enums\FeedSource;
use Database\Factories\FeedingLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedingLog extends Model
{
    /** @use HasFactory<FeedingLogFactory> */
    use HasFactory;

    protected $fillable = [
        'pond_id',
        'device_id',
        'feeding_schedule_id',
        'feed_command_id',
        'recorded_by',
        'source',
        'amount_grams',
        'status',
        'fed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => FeedingStatus::class,
            'source' => FeedSource::class,
            'amount_grams' => 'decimal:2',
            'fed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pond, $this>
     */
    public function pond(): BelongsTo
    {
        return $this->belongsTo(Pond::class);
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<FeedingSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(FeedingSchedule::class, 'feeding_schedule_id');
    }

    /**
     * @return BelongsTo<FeedCommand, $this>
     */
    public function command(): BelongsTo
    {
        return $this->belongsTo(FeedCommand::class, 'feed_command_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeSuccessful(Builder $query): void
    {
        $query->where('status', FeedingStatus::Success);
    }

    public function scopeBetweenDates(Builder $query, ?string $from, ?string $to): void
    {
        $query->when($from, fn (Builder $q) => $q->whereDate('fed_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('fed_at', '<=', $to));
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
