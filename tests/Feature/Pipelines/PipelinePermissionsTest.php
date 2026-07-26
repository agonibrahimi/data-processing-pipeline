<?php

namespace Tests\Feature\Pipelines;

use App\Models\Pipeline;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PipelinePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Role $editorRole;

    private Pipeline $pipeline;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->editorRole = Role::create(['name' => 'Editor']);
        $this->pipeline = Pipeline::factory()->for($this->owner, 'owner')->create();
    }

    private function actingAsUserWithRoles(Role ...$roles): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(collect($roles)->pluck('id'));
        Sanctum::actingAs($user);

        return $user;
    }

    private function grant(?Role $role, string $access): void
    {
        $this->pipeline->permissions()->create([
            'role_id' => $role?->id,
            'access' => $access,
        ]);
    }

    // ── Owner ─────────────────────────────────────────────

    public function test_the_owner_has_full_access_without_any_permission_rows(): void
    {
        Sanctum::actingAs($this->owner);

        $this->getJson("/api/pipelines/{$this->pipeline->id}")->assertOk();
        $this->patchJson("/api/pipelines/{$this->pipeline->id}", ['name' => 'Renamed'])->assertOk();
        $this->postJson("/api/pipelines/run/{$this->pipeline->id}")->assertOk();
        $this->deleteJson("/api/pipelines/{$this->pipeline->id}")->assertNoContent();
    }

    // ── Read ──────────────────────────────────────────────

    public function test_a_role_with_read_can_view_but_not_modify_or_run(): void
    {
        $this->grant($this->editorRole, 'read');
        $this->actingAsUserWithRoles($this->editorRole);

        $this->getJson("/api/pipelines/{$this->pipeline->id}")->assertOk();
        $this->patchJson("/api/pipelines/{$this->pipeline->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/pipelines/{$this->pipeline->id}")->assertForbidden();
        $this->postJson("/api/pipelines/run/{$this->pipeline->id}")->assertForbidden();
    }

    public function test_a_user_without_matching_role_cannot_view(): void
    {
        $this->grant($this->editorRole, 'read');

        $otherRole = Role::create(['name' => 'Other']);
        $this->actingAsUserWithRoles($otherRole);

        $this->getJson("/api/pipelines/{$this->pipeline->id}")->assertForbidden();
    }

    // ── Write implies read ────────────────────────────────

    public function test_write_access_implies_read_and_allows_update_and_delete(): void
    {
        $this->grant($this->editorRole, 'write');
        $this->actingAsUserWithRoles($this->editorRole);

        $this->getJson("/api/pipelines/{$this->pipeline->id}")->assertOk();
        $this->patchJson("/api/pipelines/{$this->pipeline->id}", ['name' => 'Renamed'])->assertOk();
        $this->postJson("/api/pipelines/run/{$this->pipeline->id}")->assertForbidden();
        $this->deleteJson("/api/pipelines/{$this->pipeline->id}")->assertNoContent();
    }

    // ── Execute ───────────────────────────────────────────

    public function test_execute_access_allows_running_only(): void
    {
        $this->grant($this->editorRole, 'execute');
        $this->actingAsUserWithRoles($this->editorRole);

        $this->postJson("/api/pipelines/run/{$this->pipeline->id}")->assertOk();
        $this->getJson("/api/pipelines/{$this->pipeline->id}")->assertForbidden();
        $this->patchJson("/api/pipelines/{$this->pipeline->id}", ['name' => 'X'])->assertForbidden();
    }

    // ── NULL role = all roles ─────────────────────────────

    public function test_a_null_role_rule_applies_to_every_role(): void
    {
        $this->grant(null, 'read');

        $randomRole = Role::create(['name' => 'CreatedLater']);
        $this->actingAsUserWithRoles($randomRole);

        $this->getJson("/api/pipelines/{$this->pipeline->id}")->assertOk();
    }

    public function test_a_null_role_rule_does_not_apply_to_users_without_roles(): void
    {
        $this->grant(null, 'read');

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/pipelines/{$this->pipeline->id}")->assertForbidden();
    }

    // ── Scoped listing ────────────────────────────────────

    public function test_pipeline_all_only_lists_visible_pipelines(): void
    {
        $user = $this->actingAsUserWithRoles($this->editorRole);

        $owned = Pipeline::factory()->for($user, 'owner')->create();

        $granted = Pipeline::factory()->create();
        $granted->permissions()->create(['role_id' => $this->editorRole->id, 'access' => 'read']);

        $public = Pipeline::factory()->create();
        $public->permissions()->create(['role_id' => null, 'access' => 'read']);

        // $this->pipeline has no rules → invisible to this user.
        $response = $this->getJson('/api/pipeline/all')->assertOk()->assertJsonCount(3, 'data');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertEqualsCanonicalizing([$owned->id, $granted->id, $public->id], $ids->all());
    }

    // ── Permissions via the API payload ───────────────────

    public function test_permissions_can_be_set_on_create_and_are_returned(): void
    {
        $this->actingAsUserWithRoles($this->editorRole);

        $response = $this->postJson('/api/pipelines', [
            'name' => 'Shared pipeline',
            'nodes' => [],
            'permissions' => [
                ['role' => 'Editor', 'access' => 'write'],
                ['role' => null, 'access' => 'read'],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonCount(2, 'data.permissions')
            ->assertJsonPath('data.permissions.0.role', 'Editor')
            ->assertJsonPath('data.permissions.0.access', 'write')
            ->assertJsonPath('data.permissions.1.role', null);

        $this->assertDatabaseCount('pipeline_permissions', 2);
    }

    public function test_permissions_are_replaced_on_update(): void
    {
        Sanctum::actingAs($this->owner);
        $this->grant($this->editorRole, 'read');

        $this->patchJson("/api/pipelines/{$this->pipeline->id}", [
            'permissions' => [['role' => null, 'access' => 'execute']],
        ])
            ->assertOk()
            ->assertJsonCount(1, 'data.permissions')
            ->assertJsonPath('data.permissions.0.access', 'execute');
    }

    public function test_unknown_role_names_are_rejected(): void
    {
        Sanctum::actingAs($this->owner);

        $this->postJson('/api/pipelines', [
            'name' => 'Bad role',
            'nodes' => [],
            'permissions' => [['role' => 'DoesNotExist', 'access' => 'read']],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions.0.role']);
    }
}
