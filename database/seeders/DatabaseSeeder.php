<?php

namespace Database\Seeders;

use App\Enums\NodeType;
use App\Models\Pipeline;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $editor = Role::firstOrCreate(['name' => 'Editor']);
        $basic = Role::firstOrCreate(['name' => 'Basic']);

        $testUser = User::factory()->create([
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
        ]);
        $testUser->roles()->attach($admin);

        User::factory()->create([
            'name' => 'Eddie Editor',
            'username' => 'editor',
            'email' => 'editor@example.com',
        ])->roles()->attach([$editor->id, $basic->id]);

        User::factory()->create([
            'name' => 'Basic Bob',
            'username' => 'basic',
            'email' => 'basic@example.com',
        ])->roles()->attach($basic);

        $this->seedDemoPipeline($testUser);
    }

    /**
     * A demo pipeline showing every node type.
     */
    private function seedDemoPipeline(User $owner): void
    {
        $pipeline = Pipeline::factory()
            ->for($owner, 'owner')
            ->create([
                'name' => 'Demo: adult users by age',
                'description' => 'Imports users from a JSON file, uppercases names, keeps adults, sorts by age, exports the result.',
            ]);

        $nodes = [
            [NodeType::Import, ['source' => 'file', 'path' => 'demo/users.json']],
            [NodeType::Transform, ['field' => 'name', 'operation' => 'uppercase']],
            [NodeType::Filter, ['field' => 'age', 'operator' => '>=', 'value' => 18]],
            [NodeType::Sort, ['field' => 'age', 'direction' => 'desc']],
            [NodeType::Export, ['destination' => 'file', 'path' => 'demo/output.json']],
        ];

        foreach ($nodes as $index => [$type, $config]) {
            $pipeline->nodes()->create([
                'sort_order' => $index,
                'type' => $type,
                'config' => $config,
            ]);
        }
    }
}
