<?php

namespace App\Policies;

use App\Enums\AccessLevel;
use App\Models\Pipeline;
use App\Models\User;

/**
 * Evaluates the data-driven access rules in pipeline_permissions.
 *
 * - The owner always has full access.
 * - write implies read (you cannot change what you cannot see).
 * - A rule with role_id = NULL applies to every role.
 */
class PipelinePolicy
{
    public function view(User $user, Pipeline $pipeline): bool
    {
        return $this->owns($user, $pipeline)
            || $this->hasAccess($user, $pipeline, [AccessLevel::Read, AccessLevel::Write]);
    }

    public function update(User $user, Pipeline $pipeline): bool
    {
        return $this->owns($user, $pipeline)
            || $this->hasAccess($user, $pipeline, [AccessLevel::Write]);
    }

    public function delete(User $user, Pipeline $pipeline): bool
    {
        return $this->owns($user, $pipeline)
            || $this->hasAccess($user, $pipeline, [AccessLevel::Write]);
    }

    public function execute(User $user, Pipeline $pipeline): bool
    {
        return $this->owns($user, $pipeline)
            || $this->hasAccess($user, $pipeline, [AccessLevel::Execute]);
    }

    private function owns(User $user, Pipeline $pipeline): bool
    {
        return $pipeline->owner_id === $user->id;
    }

    /**
     * @param  array<int, AccessLevel>  $levels
     */
    private function hasAccess(User $user, Pipeline $pipeline, array $levels): bool
    {
        $roleIds = $user->roles()->pluck('roles.id');

        if ($roleIds->isEmpty()) {
            return false;
        }

        return $pipeline->permissions()
            ->whereIn('access', array_map(fn (AccessLevel $level) => $level->value, $levels))
            ->where(function ($query) use ($roleIds) {
                $query->whereNull('role_id')->orWhereIn('role_id', $roleIds);
            })
            ->exists();
    }
}
