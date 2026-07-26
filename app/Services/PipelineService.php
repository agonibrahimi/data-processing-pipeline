<?php

namespace App\Services;

use App\Models\Pipeline;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PipelineService
{
    /**
     * Create a pipeline with its ordered nodes.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $owner, array $data): Pipeline
    {
        return DB::transaction(function () use ($owner, $data): Pipeline {
            $pipeline = new Pipeline($data);
            $pipeline->owner()->associate($owner);
            $pipeline->save();

            $this->saveNodes($pipeline, $data['nodes'] ?? []);
            $this->savePermissions($pipeline, $data['permissions'] ?? []);

            return $pipeline->load('nodes');
        });
    }

    /**
     * Update a pipeline; when "nodes" is present the node list is replaced.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Pipeline $pipeline, array $data): Pipeline
    {
        return DB::transaction(function () use ($pipeline, $data): Pipeline {
            $pipeline->fill($data)->save();

            if (array_key_exists('nodes', $data)) {
                $pipeline->nodes()->delete();
                $this->saveNodes($pipeline, $data['nodes']);
            }

            if (array_key_exists('permissions', $data)) {
                $pipeline->permissions()->delete();
                $this->savePermissions($pipeline, $data['permissions']);
            }

            return $pipeline->refresh()->load('nodes');
        });
    }

    /**
     * Delete a pipeline (nodes cascade).
     */
    public function delete(Pipeline $pipeline): void
    {
        $pipeline->delete();
    }

    /**
     * Persist nodes in the order they were given.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function saveNodes(Pipeline $pipeline, array $nodes): void
    {
        foreach (array_values($nodes) as $index => $node) {
            $pipeline->nodes()->create([
                'sort_order' => $index,
                'type' => $node['type'],
                'config' => $node['config'] ?? [],
            ]);
        }
    }

    /**
     * Persist access rules. A null role name means "all roles".
     *
     * @param  array<int, array{role: ?string, access: string}>  $permissions
     */
    private function savePermissions(Pipeline $pipeline, array $permissions): void
    {
        $roleIdsByName = Role::pluck('id', 'name');

        foreach ($permissions as $permission) {
            $pipeline->permissions()->create([
                'role_id' => $permission['role'] === null
                    ? null
                    : $roleIdsByName[$permission['role']],
                'access' => $permission['access'],
            ]);
        }
    }
}
