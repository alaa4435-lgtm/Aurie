<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Learner picture uploads: the admin's Settings page wins over config/pictures.php.
 */
final class PictureSettings
{
    public const ENABLED = 'pictures.enabled';

    public const MAX_MB = 'pictures.max_mb';

    public const MAX_COUNT = 'pictures.max_count';

    /** Allowed types: extension => MIME type. No SVG (it can run scripts) and no GIF. */
    public const TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public static function enabled(): bool
    {
        $stored = Setting::valueOf(self::ENABLED);

        return $stored === null ? (bool) config('pictures.enabled') : $stored === '1';
    }

    public static function maxMb(): int
    {
        return (int) (Setting::valueOf(self::MAX_MB) ?? config('pictures.max_mb'));
    }

    public static function maxBytes(): int
    {
        return self::maxMb() * 1024 * 1024;
    }

    public static function maxCount(): int
    {
        return (int) (Setting::valueOf(self::MAX_COUNT) ?? config('pictures.max_count'));
    }

    public static function update(bool $enabled, int $maxMb, int $maxCount): void
    {
        Setting::put(self::ENABLED, $enabled ? '1' : '0');
        Setting::put(self::MAX_MB, (string) $maxMb);
        Setting::put(self::MAX_COUNT, (string) $maxCount);
    }
}
