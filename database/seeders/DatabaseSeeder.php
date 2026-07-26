<?php

namespace Database\Seeders;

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

        User::factory()->create([
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
        ])->roles()->attach($admin);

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
    }
}
