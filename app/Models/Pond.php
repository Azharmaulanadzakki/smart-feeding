<?php

namespace App\Models;

use App\Enums\PondStatus;
use App\Models\Concerns\Searchable;
use Database\Factories\PondFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Pond extends Model
{
    /** @use HasFactory<PondFactory> */
    use HasFactory, Searchable, SoftDeletes;

    /** @var array<int, string> */
    protected array $searchable = ['name', 'code'];

    protected $fillable = [
        'farm_id',
        'farm_area_id',
        'code',
        'name',
        'fish_count',
        'capacity',
        'location_note',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => PondStatus::class,
            'fish_count' => 'integer',
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pond $pond) {
            if (blank($pond->code)) {
                $pond->code = 'KLM-'.Str::upper(Str::random(5));
            }
        });
    }

    /**
     * @return BelongsTo<Farm, $this>
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /**
     * @return BelongsTo<FarmArea, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(FarmArea::class, 'farm_area_id');
    }

    /**
     * @return HasMany<Device, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * @return HasMany<FeedingSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(FeedingSchedule::class);
    }

    /**
     * @return HasMany<FeedingLog, $this>
     */
    public function feedingLogs(): HasMany
    {
        return $this->hasMany(FeedingLog::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isPeternak()) {
            $query->whereHas('farm', fn (Builder $farm) => $farm->where('owner_id', $user->id));

            return;
        }

        $query->whereHas('devices', fn (Builder $device) => $device->where('technician_id', $user->id));
    }

    public function occupancyPercentage(): ?float
    {
        if ($this->capacity <= 0) {
            return null;
        }

        return round(min(100, ($this->fish_count / $this->capacity) * 100), 1);
    }
}
