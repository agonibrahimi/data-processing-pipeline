<?php

namespace App\Models;

use App\Enums\AccessLevel;
use App\Enums\ErrorPolicy;
use Database\Factories\PipelineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * The pipeline's role-based access rules.
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(PipelinePermission::class)->orderBy('id');
    }

    /**
     * Scope to pipelines the user may at least read:
     * owned ones, plus those granted read or write to one of the
     * user's roles (or to all roles via a NULL role rule).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $roleIds = $user->roles()->pluck('roles.id');

        return $query->where(function (Builder $q) use ($user, $roleIds) {
            $q->where('owner_id', $user->id);

            if ($roleIds->isNotEmpty()) {
                $q->orWhereHas('permissions', function (Builder $p) use ($roleIds) {
                    $p->whereIn('access', [AccessLevel::Read->value, AccessLevel::Write->value])
                        ->where(function (Builder $r) use ($roleIds) {
                            $r->whereNull('role_id')->orWhereIn('role_id', $roleIds);
                        });
                });
            }
        });
    }
}
