<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The Admin Guide's steps (/admin/guide), built like the User Guide's (App\Support\UserGuide) from its own words
 * (admin_guide.php), places and pictures. Only admins may see it, so its pictures are outside public/ and are sent by
 * AdminGuideController::picture().
 */
final class AdminGuide
{
    /** Pictures with numbered markers and a legend instead of rings. */
    private const MARKED = ['content-editor'];

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function sections(): Collection
    {
        $locale = app()->getLocale();

        return UserGuide::withPictures(
            __('admin_guide.sections'),
            self::places($locale),
            self::MARKED,
            fn (string $key): string => self::picturePath("{$key}-{$locale}"),
            fn (string $key): string => route('admin.guide.picture', "{$key}-{$locale}"),
        );
    }

    /**
     * @return array<string, list<array{0: float, 1: float, 2: float, 3: float}>> see UserGuide::places()
     */
    public static function places(string $locale): array
    {
        return UserGuide::readPlaces(resource_path("guide/admin-screenshots-{$locale}.json"));
    }

    public static function picturePath(string $picture): string
    {
        return resource_path("guide/admin/{$picture}.webp");
    }
}
