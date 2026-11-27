<?php

namespace App\Models;

use App\Enums\GraphNodeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GraphNode extends Model
{
    protected $fillable = [
        'farm_id',
        'name',
        'type',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'type' => GraphNodeType::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * @return BelongsTo<Farm, $this>
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /**
     * @return HasMany<GraphEdge, $this>
     */
    public function outgoingEdges(): HasMany
    {
        return $this->hasMany(GraphEdge::class, 'from_node_id');
    }

    /**
     * @return HasMany<GraphEdge, $this>
     */
    public function incomingEdges(): HasMany
    {
        return $this->hasMany(GraphEdge::class, 'to_node_id');
    }
}
