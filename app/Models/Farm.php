<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Database\Factories\FarmFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Farm extends Model
{
    /** @use HasFactory<FarmFactory> */
    use HasFactory, Searchable, SoftDeletes;

    /** @var array<int, string> */
    protected array $searchable = ['name', 'code', 'city'];

    protected $fillable = [
        'owner_id',
        'code',
        'name',
        'address',
        'village',
        'district',
        'city',
        'province',
        'latitude',
        'longitude',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Farm $farm) {
            if (blank($farm->code)) {
                $farm->code = 'FRM-'.Str::upper(Str::random(6));
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<FarmArea, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(FarmArea::class);
    }

    /**
     * @return HasMany<Pond, $this>
     */
    public function ponds(): HasMany
    {
        return $this->hasMany(Pond::class);
    }

    /**
     * @return HasManyThrough<Device, Pond, $this>
     */
    public function devices(): HasManyThrough
    {
        return $this->hasManyThrough(Device::class, Pond::class);
    }

    /**
     * Isolasi data: admin melihat semua, peternak hanya miliknya,
     * teknisi hanya peternakan yang memiliki perangkat yang ditugaskan padanya.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isPeternak()) {
            $query->where('owner_id', $user->id);

            return;
        }

        $query->whereHas('devices', fn (Builder $device) => $device->where('technician_id', $user->id));
    }
}
