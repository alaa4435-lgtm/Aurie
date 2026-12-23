<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The learner profile (/u/{username}): a unique username, a short bio, a cover picture and public/private.
 * Existing accounts get a username made from their name (or email), like App\Support\Username does for new ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
            $table->string('bio', 160)->nullable()->after('avatar');
            $table->string('cover')->nullable()->after('bio');
            $table->boolean('profile_public')->default(false)->after('cover');
        });

        $taken = [];

        DB::table('users')->orderBy('id')->select(['id', 'name', 'email'])->each(function (object $user) use (&$taken) {
            $base = $this->base($user->name) ?: $this->base(Str::before($user->email, '@')) ?: 'user'.$user->id;
            $username = $base;

            for ($n = 2; isset($taken[$username]); $n++) {
                $username = Str::limit($base, 30 - strlen("_{$n}"), '')."_{$n}";
            }

            $taken[$username] = true;
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'bio', 'cover', 'profile_public']);
        });
    }

    /**
     * Lowercase a-z, 0-9 and _, at least 3 characters, at most 30; '' when nothing usable is left.
     */
    private function base(?string $text): string
    {
        $base = trim((string) preg_replace('/_+/', '_', (string) preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii((string) $text)))), '_');
        $base = rtrim(Str::limit($base, 30, ''), '_');

        return strlen($base) >= 3 ? $base : '';
    }
};
