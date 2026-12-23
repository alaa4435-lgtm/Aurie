<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A site setting the admin changed (App\Support\AiSettings reads them); no row = the config/ default.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /**
     * Read once per request: the workspace asks for the same setting several times.
     */
    public static function valueOf(string $key): ?string
    {
        $read = app(self::class.'.read');

        if (! $read->offsetExists($key)) {
            $read[$key] = static::query()->find($key)?->value;
        }

        return $read[$key];
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        app(self::class.'.read')[$key] = $value;
    }
}
