<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The AI mentor's switches: the admin's Settings page wins over config/ai.php.
 */
final class AiSettings
{
    public const ENABLED = 'ai.enabled';

    public const DAILY_LIMIT = 'ai.daily_limit';

    /**
     * Turned on by the admin (default: config ai.enabled).
     */
    public static function enabled(): bool
    {
        $stored = Setting::valueOf(self::ENABLED);

        return $stored === null ? (bool) config('ai.enabled') : $stored === '1';
    }

    /**
     * The API key is set in .env.
     */
    public static function configured(): bool
    {
        return filled(config('ai.api_key'));
    }

    /**
     * Turned on and able to answer.
     */
    public static function available(): bool
    {
        return self::enabled() && self::configured();
    }

    /**
     * Successful requests per learner per day; null = no limit.
     */
    public static function dailyLimit(): ?int
    {
        $stored = Setting::valueOf(self::DAILY_LIMIT);
        $limit = $stored === null ? (int) config('ai.daily_limit') : (int) $stored;

        return $limit > 0 ? $limit : null;
    }

    public static function update(bool $enabled, ?int $dailyLimit): void
    {
        Setting::put(self::ENABLED, $enabled ? '1' : '0');
        Setting::put(self::DAILY_LIMIT, (string) ($dailyLimit ?? 0));
    }
}
