<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Profile usernames (/u/{username}): lowercase letters, numbers and underscore, 3 to 30 characters, unique.
 */
class Username
{
    public const PATTERN = '/^[a-z0-9_]{3,30}$/';

    /**
     * A free username made from a name, else from an email, else "user" + a number: sara_haddad, sara_haddad_2…
     */
    public static function generate(?string $name, ?string $email = null, ?int $ignoreId = null): string
    {
        $base = self::base($name) ?: self::base(Str::before((string) $email, '@')) ?: 'user'.random_int(1000, 99999);
        $username = $base;

        for ($n = 2; self::taken($username, $ignoreId); $n++) {
            $username = Str::limit($base, 30 - strlen("_{$n}"), '')."_{$n}";
        }

        return $username;
    }

    /**
     * Lowercase a-z, 0-9 and _ (Arabic and other letters drop out), 3 to 30 characters; '' when nothing usable is left.
     */
    public static function base(?string $text): string
    {
        $base = trim((string) preg_replace('/_+/', '_', (string) preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii((string) $text)))), '_');
        $base = rtrim(Str::limit($base, 30, ''), '_');

        return strlen($base) >= 3 ? $base : '';
    }

    private static function taken(string $username, ?int $ignoreId): bool
    {
        return User::query()->where('username', $username)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists();
    }
}
