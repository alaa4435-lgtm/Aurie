<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(AdminSeeder::class);

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'role' => 'learner',
                'email_verified_at' => now(),
            ]
        );

        $this->call([
            TemplateSeeder::class,
            StageSeeder::class,
            StageGuideSeeder::class,
            StageBuildSeeder::class,
        ]);
    }
}
