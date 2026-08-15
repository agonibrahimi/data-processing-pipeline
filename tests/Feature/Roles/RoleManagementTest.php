<?php

namespace Tests\Feature\Roles;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => 'Admin']));

        return $user;
    }

    public function test_admin_can_list_roles_with_user_counts(): void
    {
        $admin = $this->admin();
        Role::create(['name' => 'Editor'])->users()->attach($admin);

        Sanctum::actingAs($admin);

        $this->getJson('/api/roles')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Admin')
            ->assertJsonPath('data.1.name', 'Editor')
            ->assertJsonPath('data.1.users_count', 1);
    }

    public function test_admin_can_create_a_role(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/roles', ['name' => 'Analyst'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Analyst')
            ->assertJsonPath('data.built_in', false);

        $this->assertDatabaseHas('roles', ['name' => 'Analyst']);
    }

    public function test_role_names_must_be_unique(): void
    {
        Sanctum::actingAs($this->admin());
        Role::create(['name' => 'Analyst']);

        $this->postJson('/api/roles', ['name' => 'Analyst'])
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('name');
    }

    public function test_admin_can_rename_a_custom_role(): void
    {
        Sanctum::actingAs($this->admin());
        $role = Role::create(['name' => 'Analyst']);

        $this->putJson("/api/roles/{$role->id}", ['name' => 'Data Analyst'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Data Analyst');

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'Data Analyst']);
    }

    public function test_admin_can_delete_a_custom_role(): void
    {
        Sanctum::actingAs($this->admin());
        $role = Role::create(['name' => 'Analyst']);

        $this->deleteJson("/api/roles/{$role->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_built_in_roles_cannot_be_renamed(): void
    {
        Sanctum::actingAs($this->admin());
        $editor = Role::create(['name' => 'Editor']);

        $this->putJson("/api/roles/{$editor->id}", ['name' => 'Renamed'])
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('name');

        $this->assertDatabaseHas('roles', ['id' => $editor->id, 'name' => 'Editor']);
    }

    public function test_built_in_roles_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->admin());
        $basic = Role::create(['name' => 'Basic']);

        $this->deleteJson("/api/roles/{$basic->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('roles', ['id' => $basic->id]);
    }

    public function test_non_admin_cannot_manage_roles(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => 'Editor']));

        Sanctum::actingAs($user);

        $this->getJson('/api/roles')->assertForbidden();
        $this->postJson('/api/roles', ['name' => 'Analyst'])->assertForbidden();
    }

    public function test_guests_cannot_manage_roles(): void
    {
        $this->getJson('/api/roles')->assertUnauthorized();
    }
}
