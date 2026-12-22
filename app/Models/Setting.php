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

    public static function valueOf(string $key): ?string
    {
        return static::query()->find($key)?->value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
