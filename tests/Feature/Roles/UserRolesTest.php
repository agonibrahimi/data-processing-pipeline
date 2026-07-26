<?php

namespace Tests\Feature\Roles;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_have_multiple_roles(): void
    {
        $user = User::factory()->create();
        $roles = Role::factory()->count(3)->create();

        $user->roles()->attach($roles);

        $this->assertCount(3, $user->fresh()->roles);
    }

    public function test_has_role_matches_by_name_case_insensitively(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::factory()->create(['name' => 'Admin']));

        $user->refresh();

        $this->assertTrue($user->hasRole('Admin'));
        $this->assertTrue($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('Editor'));
    }

    public function test_roles_can_be_detached(): void
    {
        $user = User::factory()->create();
        $role = Role::factory()->create();

        $user->roles()->attach($role);
        $user->roles()->detach($role);

        $this->assertCount(0, $user->fresh()->roles);
    }

    public function test_role_names_are_unique(): void
    {
        Role::create(['name' => 'Admin']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        Role::create(['name' => 'Admin']);
    }

    public function test_deleting_a_role_removes_its_assignments_but_not_the_users(): void
    {
        $user = User::factory()->create();
        $role = Role::factory()->create();
        $user->roles()->attach($role);

        $role->delete();

        $this->assertDatabaseCount('role_user', 0);
        $this->assertModelExists($user);
    }

    public function test_seeder_creates_demo_roles_and_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['Admin', 'Basic', 'Editor'],
            Role::pluck('name')->sort()->values()->all()
        );

        $this->assertTrue(User::where('username', 'testuser')->first()->hasRole('Admin'));

        $editor = User::where('username', 'editor')->first();
        $this->assertTrue($editor->hasRole('Editor'));
        $this->assertTrue($editor->hasRole('Basic'));

        $this->assertTrue(User::where('username', 'basic')->first()->hasRole('Basic'));
    }
}
