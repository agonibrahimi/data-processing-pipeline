<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Role CRUD and user-role assignment.
 *
 * Built-in roles (see Role::BUILT_IN) back pipeline permissions and cannot be
 * renamed or deleted — deleting one would cascade-drop the pipeline_permissions
 * rows that reference it. Assigning built-in roles to users is still allowed.
 */
class RoleService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Role
    {
        return Role::create(['name' => $data['name']]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data): Role
    {
        $this->guardBuiltIn($role, 'renamed');

        $role->update(['name' => $data['name']]);

        return $role;
    }

    public function delete(Role $role): void
    {
        $this->guardBuiltIn($role, 'deleted');

        $role->delete();
    }

    /**
     * Add the given roles to a user without removing existing ones.
     *
     * @param  array<int, int>  $roleIds
     */
    public function attach(User $user, array $roleIds): User
    {
        $user->roles()->syncWithoutDetaching($roleIds);

        return $user->load('roles');
    }

    /**
     * Replace the user's roles with exactly the given set.
     *
     * @param  array<int, int>  $roleIds
     */
    public function sync(User $user, array $roleIds): User
    {
        $admin = Role::where('name', 'Admin')->first();

        if ($admin !== null && ! in_array($admin->id, array_map('intval', $roleIds), true)) {
            $this->guardLastAdmin($user, $admin);
        }

        $user->roles()->sync($roleIds);

        return $user->load('roles');
    }

    public function detach(User $user, Role $role): User
    {
        if ($role->name === 'Admin') {
            $this->guardLastAdmin($user, $role);
        }

        $user->roles()->detach($role);

        return $user->load('roles');
    }

    /**
     * Prevent stripping the Admin role from the only remaining administrator.
     *
     * @throws ValidationException  when $user is the last user with the Admin role
     */
    private function guardLastAdmin(User $user, Role $admin): void
    {
        $userIsAdmin = $user->roles()->where('roles.id', $admin->id)->exists();

        if ($userIsAdmin && $admin->users()->count() <= 1) {
            throw ValidationException::withMessages([
                'roles' => 'Cannot remove the Admin role from the last administrator.',
            ]);
        }
    }

    /**
     * @throws ValidationException  when the role is built-in
     */
    private function guardBuiltIn(Role $role, string $action): void
    {
        if ($role->isBuiltIn()) {
            throw ValidationException::withMessages([
                'name' => "The '{$role->name}' role is built-in and cannot be {$action}.",
            ]);
        }
    }
}
