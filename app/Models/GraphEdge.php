<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GraphEdge extends Model
{
    protected $fillable = [
        'from_node_id',
        'to_node_id',
        'distance_km',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'float',
        ];
    }

    /**
     * @return BelongsTo<GraphNode, $this>
     */
    public function from(): BelongsTo
    {
        return $this->belongsTo(GraphNode::class, 'from_node_id');
    }

    /**
     * @return BelongsTo<GraphNode, $this>
     */
    public function to(): BelongsTo
    {
        return $this->belongsTo(GraphNode::class, 'to_node_id');
    }
}
