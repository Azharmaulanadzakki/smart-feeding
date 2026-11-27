<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FarmArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id',
        'name',
        'description',
    ];

    /**
     * @return BelongsTo<Farm, $this>
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /**
     * @return HasMany<Pond, $this>
     */
    public function ponds(): HasMany
    {
        return $this->hasMany(Pond::class);
    }
}
