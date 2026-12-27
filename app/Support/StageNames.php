<?php

namespace App\Support;

use App\Models\Stage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;

/**
 * The names of the stages as everyone reads them. The originals are in the language files (catalog.stages.<part>) and
 * never change; a name the admin wrote is in stages.name_en and stages.name_ar, and empty = the original.
 *
 * A name belongs to a part, not to one project: "hero" and "footer" are in both projects, so every step of the part
 * holds the same name. A page that has the stage asks Stage::localizedTitle(), which needs no query.
 */
final class StageNames
{
    public const LOCALES = ['en', 'ar'];

    public const MAX_LENGTH = 60;

    /**
     * The original name; null for a part that is not in the language files.
     */
    public static function original(string $part, string $locale): ?string
    {
        $key = "catalog.stages.{$part}";

        return Lang::has($key, $locale) ? __($key, [], $locale) : null;
    }

    /**
     * The name in the current language, for a page without stages (the home page). The names are read once per request.
     */
    public static function of(string $part): string
    {
        $request = request()->attributes;

        if (! $request->has(self::class)) {
            $request->set(self::class, Stage::query()->guides()->get()->keyBy(fn (Stage $stage): string => $stage->partSlug()));
        }

        return $request->get(self::class)->get($part)?->localizedTitle() ?? self::original($part, app()->getLocale()) ?? $part;
    }

    /**
     * Keeps a name only where it differs from the original, in every step of the part; an empty one brings the original back.
     *
     * @param  array<string, string|null>  $names  locale => name
     * @return bool whether something changed
     */
    public static function save(Stage $stage, array $names): bool
    {
        $part = $stage->partSlug();
        $columns = [];

        foreach ($names as $locale => $name) {
            $columns["name_{$locale}"] = in_array($name, [null, '', self::original($part, $locale) ?? $stage->title], true) ? null : $name;
        }

        $steps = Stage::query()->whereIn('slug', ["{$part}-guide", "{$part}-build"])->get()
            ->filter(fn (Stage $step): bool => $step->only(array_keys($columns)) !== $columns);

        if ($steps->isEmpty()) {
            return false;
        }

        // Only the steps that differ, and only when there are some
        Stage::query()->whereKey($steps->modelKeys())->update($columns);
        request()->attributes->remove(self::class);

        return true;
    }

    /**
     * The saved names of a part as they are in the database now.
     *
     * @return list<array{name_en: string|null, name_ar: string|null}>
     */
    public static function saved(string $part): array
    {
        return Stage::query()->where(fn (Builder $steps) => $steps->where('slug', "{$part}-guide")->orWhere('slug', "{$part}-build"))
            ->orderBy('id')->get()->map(fn (Stage $step): array => $step->only(['name_en', 'name_ar']))->all();
    }
}
