<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\UserRolesRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class UserRoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roles,
    ) {}

    /**
     * Add roles to a user, keeping any already assigned.
     *
     * POST /api/users/{user}/roles
     */
    public function store(UserRolesRequest $request, User $user): UserResource
    {
        Gate::authorize('manage-roles');

        $user = $this->roles->attach($user, $request->validated('role_ids'));

        return UserResource::make($user);
    }

    /**
     * Replace a user's roles with exactly the given set.
     *
     * PUT /api/users/{user}/roles
     */
    public function update(UserRolesRequest $request, User $user): UserResource
    {
        Gate::authorize('manage-roles');

        $user = $this->roles->sync($user, $request->validated('role_ids'));

        return UserResource::make($user);
    }

    /**
     * Remove a single role from a user.
     *
     * DELETE /api/users/{user}/roles/{role}
     */
    public function destroy(User $user, Role $role): JsonResponse
    {
        Gate::authorize('manage-roles');

        $this->roles->detach($user, $role);

        return response()->json(null, 204);
    }
}
