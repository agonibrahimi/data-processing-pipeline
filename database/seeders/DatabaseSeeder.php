<?php

namespace Database\Seeders;

use App\Enums\ErrorPolicy;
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

        $eddie = User::factory()->create([
            'name' => 'Eddie Editor',
            'username' => 'editor',
            'email' => 'editor@example.com',
        ]);
        $eddie->roles()->attach([$editor->id, $basic->id]);

        User::factory()->create([
            'name' => 'Basic Bob',
            'username' => 'basic',
            'email' => 'basic@example.com',
        ])->roles()->attach($basic);

        $this->writeDemoInputFiles();
        $this->seedDemoPipelines($testUser, $eddie);
    }

    /**
     * Demo pipelines covering every source, destination, error policy
     * and permission shape. Access rules ("all" = every role):
     *
     *   #1 read: all, execute: Editor        #4 write+execute: Admin
     *   #2 read: Basic                       #5 private (owner only)
     *   #3 read: all
     */
    private function seedDemoPipelines(User $testUser, User $eddie): void
    {
        // 1. File import → transform → filter → sort → file export.
        $this->createPipeline($testUser, 'Adult users by age',
            'Imports users from a JSON file, uppercases names, keeps adults, sorts by age, exports to demo/output.json.',
            ErrorPolicy::Halt, [
                [NodeType::Import, ['source' => 'file', 'path' => 'demo/users.json']],
                [NodeType::Transform, ['field' => 'name', 'operation' => 'uppercase']],
                [NodeType::Filter, ['field' => 'age', 'operator' => '>=', 'value' => 18]],
                [NodeType::Sort, ['field' => 'age', 'direction' => 'desc']],
                [NodeType::Export, ['destination' => 'file', 'path' => 'demo/output.json']],
            ], [[null, 'read'], ['Editor', 'execute']]);

        // 2. Database import → transform → sort → file export.
        $this->createPipeline($testUser, 'Database users report',
            'Imports all rows from the users table, uppercases names, sorts alphabetically, exports to demo/users-report.json.',
            ErrorPolicy::Halt, [
                [NodeType::Import, ['source' => 'database', 'table' => 'users']],
                [NodeType::Transform, ['field' => 'name', 'operation' => 'uppercase']],
                [NodeType::Sort, ['field' => 'name', 'direction' => 'asc']],
                [NodeType::Export, ['destination' => 'file', 'path' => 'demo/users-report.json']],
            ], [['Basic', 'read']]);

        // 3. HTTP API import → transform → sort (needs internet at run time).
        $this->createPipeline($eddie, 'Public API users',
            'Imports users from jsonplaceholder.typicode.com (HTTP source), uppercases names, sorts them. Requires internet access when run.',
            ErrorPolicy::Halt, [
                [NodeType::Import, ['source' => 'http_api', 'url' => 'https://jsonplaceholder.typicode.com/users']],
                [NodeType::Transform, ['field' => 'name', 'operation' => 'uppercase']],
                [NodeType::Sort, ['field' => 'name', 'direction' => 'asc']],
            ], [[null, 'read']]);

        // 4. File import → number/array transforms → sort → database export.
        $this->createPipeline($eddie, 'Salary raise (database export)',
            'Imports salaries from a JSON file, applies a 10% raise rounded to 2 decimals, sorts by salary, exports into the demo_processed_salaries table.',
            ErrorPolicy::Halt, [
                [NodeType::Import, ['source' => 'file', 'path' => 'demo/salaries.json']],
                [NodeType::Transform, ['field' => 'salary', 'operation' => 'multiply', 'value' => 1.1]],
                [NodeType::Transform, ['field' => 'salary', 'operation' => 'round', 'precision' => 2]],
                [NodeType::Sort, ['field' => 'salary', 'direction' => 'desc']],
                [NodeType::Export, ['destination' => 'database', 'table' => 'demo_processed_salaries']],
            ], [['Admin', 'write'], ['Admin', 'execute']]);

        // 5. A deliberately broken node under the "skip" policy — owner only.
        $this->createPipeline($testUser, 'Skip policy demo (faulty node)',
            'The second node is misconfigured (multiply without a value). With on_error=skip the pipeline still succeeds and the faulty node is bypassed.',
            ErrorPolicy::Skip, [
                [NodeType::Import, ['source' => 'file', 'path' => 'demo/users.json']],
                [NodeType::Transform, ['field' => 'age', 'operation' => 'multiply']],
                [NodeType::Filter, ['field' => 'age', 'operator' => '>=', 'value' => 18]],
            ], []);
    }

    /**
     * @param  array<int, array{0: NodeType, 1: array<string, mixed>}>  $nodes
     * @param  array<int, array{0: ?string, 1: string}>  $permissions  [roleName|null, access]
     */
    private function createPipeline(
        User $owner,
        string $name,
        string $description,
        ErrorPolicy $onError,
        array $nodes,
        array $permissions = [],
    ): void {
        $pipeline = Pipeline::factory()
            ->for($owner, 'owner')
            ->create([
                'name' => $name,
                'description' => $description,
                'on_error' => $onError,
            ]);

        foreach ($nodes as $index => [$type, $config]) {
            $pipeline->nodes()->create([
                'sort_order' => $index,
                'type' => $type,
                'config' => $config,
            ]);
        }

        foreach ($permissions as [$roleName, $access]) {
            $pipeline->permissions()->create([
                'role_id' => $roleName === null ? null : Role::where('name', $roleName)->value('id'),
                'access' => $access,
            ]);
        }
    }

    private function writeDemoInputFiles(): void
    {
        $directory = storage_path('app/demo');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($directory.'/users.json', json_encode([
            ['name' => 'ana', 'age' => 22],
            ['name' => 'bob', 'age' => 17],
            ['name' => 'cleo', 'age' => 30],
            ['name' => 'dan', 'age' => 41],
        ], JSON_PRETTY_PRINT));

        file_put_contents($directory.'/salaries.json', json_encode([
            ['name' => 'ana', 'salary' => 42000, 'skills' => ['php', 'laravel']],
            ['name' => 'bob', 'salary' => 38500.50, 'skills' => ['js', 'react', 'js']],
            ['name' => 'cleo', 'salary' => 55250.75, 'skills' => ['go']],
        ], JSON_PRETTY_PRINT));
    }
}
