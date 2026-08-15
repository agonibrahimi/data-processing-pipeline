<?php

namespace Tests\Feature\Roles;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserRoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => 'Admin']));

        return $user;
    }

    public function test_admin_can_attach_roles_without_removing_existing(): void
    {
        Sanctum::actingAs($this->admin());

        $target = User::factory()->create();
        $editor = Role::create(['name' => 'Editor']);
        $basic = Role::create(['name' => 'Basic']);
        $target->roles()->attach($editor);

        $this->postJson("/api/users/{$target->id}/roles", ['role_ids' => [$basic->id]])
            ->assertOk()
            ->assertJsonCount(2, 'data.roles');

        $this->assertTrue($target->fresh()->hasRole('Editor'));
        $this->assertTrue($target->fresh()->hasRole('Basic'));
    }

    public function test_admin_can_sync_roles_replacing_the_set(): void
    {
        Sanctum::actingAs($this->admin());

        $target = User::factory()->create();
        $editor = Role::create(['name' => 'Editor']);
        $basic = Role::create(['name' => 'Basic']);
        $target->roles()->attach($editor);

        $this->putJson("/api/users/{$target->id}/roles", ['role_ids' => [$basic->id]])
            ->assertOk()
            ->assertJsonCount(1, 'data.roles');

        $this->assertFalse($target->fresh()->hasRole('Editor'));
        $this->assertTrue($target->fresh()->hasRole('Basic'));
    }

    public function test_syncing_an_empty_set_clears_all_roles(): void
    {
        Sanctum::actingAs($this->admin());

        $target = User::factory()->create();
        $target->roles()->attach(Role::create(['name' => 'Editor']));

        $this->putJson("/api/users/{$target->id}/roles", ['role_ids' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.roles');

        $this->assertCount(0, $target->fresh()->roles);
    }

    public function test_admin_can_detach_a_single_role(): void
    {
        Sanctum::actingAs($this->admin());

        $target = User::factory()->create();
        $editor = Role::create(['name' => 'Editor']);
        $basic = Role::create(['name' => 'Basic']);
        $target->roles()->attach([$editor->id, $basic->id]);

        $this->deleteJson("/api/users/{$target->id}/roles/{$editor->id}")
            ->assertNoContent();

        $this->assertFalse($target->fresh()->hasRole('Editor'));
        $this->assertTrue($target->fresh()->hasRole('Basic'));
    }

    public function test_unknown_role_ids_are_rejected(): void
    {
        Sanctum::actingAs($this->admin());
        $target = User::factory()->create();

        $this->postJson("/api/users/{$target->id}/roles", ['role_ids' => [9999]])
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('role_ids.0');
    }

    public function test_cannot_detach_admin_from_the_last_admin(): void
    {
        $admin = $this->admin(); // the only Admin
        Sanctum::actingAs($admin);

        $adminRole = Role::where('name', 'Admin')->first();

        $this->deleteJson("/api/users/{$admin->id}/roles/{$adminRole->id}")
            ->assertStatus(422);

        $this->assertTrue($admin->fresh()->hasRole('Admin'));
    }

    public function test_can_detach_admin_when_another_admin_exists(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);

        $adminRole = Role::where('name', 'Admin')->first();
        $other = User::factory()->create();
        $other->roles()->attach($adminRole);

        $this->deleteJson("/api/users/{$other->id}/roles/{$adminRole->id}")
            ->assertNoContent();

        $this->assertFalse($other->fresh()->hasRole('Admin'));
    }

    public function test_cannot_sync_away_admin_from_the_last_admin(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);

        $editor = Role::create(['name' => 'Editor']);

        // Syncing to a set without Admin would strip the last administrator.
        $this->putJson("/api/users/{$admin->id}/roles", ['role_ids' => [$editor->id]])
            ->assertStatus(422);

        $this->assertTrue($admin->fresh()->hasRole('Admin'));
    }

    public function test_can_sync_away_admin_when_another_admin_exists(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);

        $adminRole = Role::where('name', 'Admin')->first();
        $editor = Role::create(['name' => 'Editor']);
        $other = User::factory()->create();
        $other->roles()->attach($adminRole);

        $this->putJson("/api/users/{$admin->id}/roles", ['role_ids' => [$editor->id]])
            ->assertOk();

        $this->assertFalse($admin->fresh()->hasRole('Admin'));
        $this->assertTrue($other->fresh()->hasRole('Admin'));
    }

    public function test_non_admin_cannot_assign_roles(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => 'Editor']));
        Sanctum::actingAs($user);

        $target = User::factory()->create();
        $basic = Role::create(['name' => 'Basic']);

        $this->postJson("/api/users/{$target->id}/roles", ['role_ids' => [$basic->id]])
            ->assertForbidden();
    }
}
