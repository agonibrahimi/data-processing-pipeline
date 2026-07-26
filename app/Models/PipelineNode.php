<?php

namespace App\Models;

use App\Enums\NodeType;
use Database\Factories\PipelineNodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sort_order', 'type', 'config'])]
class PipelineNode extends Model
{
    /** @use HasFactory<PipelineNodeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NodeType::class,
            'config' => 'array',
        ];
    }

    /**
     * The pipeline this node belongs to.
     */
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }
}
