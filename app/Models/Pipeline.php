<?php

namespace App\Models;

use App\Enums\ErrorPolicy;
use Database\Factories\PipelineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'on_error'])]
class Pipeline extends Model
{
    /** @use HasFactory<PipelineFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'on_error' => ErrorPolicy::class,
        ];
    }

    /**
     * The user that owns this pipeline.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * The pipeline's nodes in execution order.
     */
    public function nodes(): HasMany
    {
        return $this->hasMany(PipelineNode::class)->orderBy('sort_order');
    }
}
