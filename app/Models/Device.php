<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Models\Concerns\Searchable;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory, Searchable, SoftDeletes;

    /** @var array<int, string> */
    protected array $searchable = ['name', 'device_code'];

    protected $fillable = [
        'pond_id',
        'technician_id',
        'device_code',
        'name',
        'model',
        'firmware_version',
        'status',
        'is_simulation',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'is_simulation' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Device $device) {
            if (blank($device->device_code)) {
                $device->device_code = 'ESP32-'.Str::upper(Str::random(6));
            }
        });
    }

    /**
     * @return BelongsTo<Pond, $this>
     */
    public function pond(): BelongsTo
    {
        return $this->belongsTo(Pond::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * @return HasMany<FeedCommand, $this>
     */
    public function commands(): HasMany
    {
        return $this->hasMany(FeedCommand::class);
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

        if ($user->isTeknisi()) {
            $query->where('technician_id', $user->id);

            return;
        }

        $query->whereHas('pond.farm', fn (Builder $farm) => $farm->where('owner_id', $user->id));
    }

    public function isReady(): bool
    {
        return $this->status->canReceiveCommand();
    }
}
