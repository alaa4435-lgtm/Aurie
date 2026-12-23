<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Hash;

/**
 * The admin account comes from config/admin.php (.env), never from a password in the code.
 */
it('creates the admin from the settings, as an active verified admin', function () {
    config(['admin.email' => 'boss@example.com', 'admin.name' => 'Boss', 'admin.password' => 'A-strong-pass-2026']);

    $this->seed(AdminSeeder::class);

    $admin = User::where('email', 'boss@example.com')->sole();
    expect($admin->name)->toBe('Boss')
        ->and($admin->role)->toBe('admin')
        ->and($admin->status)->toBe('active')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('A-strong-pass-2026', $admin->password))->toBeTrue();
});

it('never overwrites the password or name of an admin that already exists, and makes it an active admin again', function () {
    $existing = User::factory()->create(['email' => 'boss@example.com', 'name' => 'Old Name', 'password' => 'kept-password-123', 'status' => 'suspended']);
    config(['admin.email' => 'boss@example.com', 'admin.name' => 'New Name', 'admin.password' => 'other-password-456']);

    $this->seed(AdminSeeder::class);

    $admin = $existing->fresh();
    expect(Hash::check('kept-password-123', $admin->password))->toBeTrue()
        ->and($admin->name)->toBe('Old Name')
        ->and($admin->role)->toBe('admin')
        ->and($admin->status)->toBe('active');
});

it('stops in production when ADMIN_PASSWORD is empty', function () {
    config(['admin.email' => 'boss@example.com', 'admin.password' => null]);
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => (new AdminSeeder)->run())->toThrow(RuntimeException::class, 'ADMIN_PASSWORD is empty');
    expect(User::where('email', 'boss@example.com')->exists())->toBeFalse();
});

it('makes a random strong password locally when ADMIN_PASSWORD is empty, and prints it once', function () {
    config(['admin.email' => 'boss@example.com', 'admin.password' => '']);

    $this->artisan('db:seed', ['--class' => AdminSeeder::class])
        ->expectsOutputToContain('Admin account boss@example.com was created with this password')
        ->assertSuccessful();

    $admin = User::where('email', 'boss@example.com')->sole();
    expect($admin->role)->toBe('admin')->and($admin->password)->not->toBeEmpty();

    // A second run creates nothing and prints no password
    $this->artisan('db:seed', ['--class' => AdminSeeder::class])
        ->doesntExpectOutputToContain('was created with this password')
        ->assertSuccessful();
});

it('keeps no password in the seeder code, and the keys in .env.example are empty', function () {
    $seeder = file_get_contents(database_path('seeders/AdminSeeder.php'));
    $example = file_get_contents(base_path('.env.example'));

    expect($seeder)->not->toContain('ChangeMe')->not->toContain("env('")
        ->and($example)->toMatch('/^ADMIN_EMAIL=\s*$/m')
        ->toMatch('/^ADMIN_NAME=\s*$/m')
        ->toMatch('/^ADMIN_PASSWORD=\s*$/m');
});
