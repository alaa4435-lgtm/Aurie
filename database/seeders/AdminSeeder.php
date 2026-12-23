<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The first admin account, from config/admin.php (ADMIN_EMAIL, ADMIN_NAME, ADMIN_PASSWORD in .env).
 * An admin that already exists keeps its password and name: a re-seed only makes sure it is an active admin.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) (config('admin.email') ?: 'admin@aurie.test');
        $admin = User::query()->where('email', $email)->first();

        if ($admin === null) {
            $admin = new User([
                'name' => (string) (config('admin.name') ?: 'Aurie Admin'),
                'email' => $email,
                'password' => $this->password($email),
            ]);
        }

        $admin->forceFill([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }

    /**
     * ADMIN_PASSWORD, or locally a random strong one printed once. Production needs it set.
     */
    private function password(string $email): string
    {
        $password = (string) config('admin.password');

        if ($password !== '') {
            return $password;
        }

        if (app()->isProduction()) {
            throw new RuntimeException('ADMIN_PASSWORD is empty. Set ADMIN_PASSWORD in .env before seeding the admin account in production.');
        }

        $password = Str::password(20);
        $this->command?->warn("Admin account {$email} was created with this password (shown once, it is not saved anywhere): {$password}");

        return $password;
    }
}
