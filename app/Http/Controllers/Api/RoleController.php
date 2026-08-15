<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roles,
    ) {}

    /**
     * List all roles with a count of their assigned users.
     *
     * GET /api/roles
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('manage-roles');

        return RoleResource::collection(
            Role::query()->withCount('users')->orderBy('name')->get()
        );
    }

    /**
     * Create a role.
     *
     * POST /api/roles
     */
    public function store(StoreRoleRequest $request): JsonResponse
    {
        Gate::authorize('manage-roles');

        $role = $this->roles->create($request->validated());

        return RoleResource::make($role)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single role with the users assigned to it.
     *
     * GET /api/roles/{role}
     */
    public function show(Role $role): RoleResource
    {
        Gate::authorize('manage-roles');

        return RoleResource::make($role->load('users'));
    }

    /**
     * Rename a role. Built-in roles cannot be renamed.
     *
     * PUT/PATCH /api/roles/{role}
     */
    public function update(UpdateRoleRequest $request, Role $role): RoleResource
    {
        Gate::authorize('manage-roles');

        $role = $this->roles->update($role, $request->validated());

        return RoleResource::make($role);
    }

    /**
     * Delete a role. Built-in roles cannot be deleted.
     *
     * DELETE /api/roles/{role}
     */
    public function destroy(Role $role): JsonResponse
    {
        Gate::authorize('manage-roles');

        $this->roles->delete($role);

        return response()->json(null, 204);
    }
}
