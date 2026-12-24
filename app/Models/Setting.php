<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalogue;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use FlushesCatalogue;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * Read a setting group, filling in defaults from config/shop.php.
     *
     * @return array<string, mixed>
     */
    public static function group(string $key): array
    {
        $stored = static::find($key)?->value ?? [];

        return self::merge(config("shop.defaults.{$key}", []), $stored);
    }

    /**
     * Saved values over the defaults. Named groups (such as social links) merge key by key;
     * lists (such as FAQ questions) are replaced whole, so a removed item stays removed.
     *
     * @param  array<array-key, mixed>  $defaults
     * @param  array<array-key, mixed>  $stored
     * @return array<array-key, mixed>
     */
    private static function merge(array $defaults, array $stored): array
    {
        foreach ($stored as $key => $value) {
            $defaults[$key] = is_array($value) && is_array($defaults[$key] ?? null) && ! array_is_list($value) && ! array_is_list($defaults[$key])
                ? self::merge($defaults[$key], $value)
                : $value;
        }

        return $defaults;
    }

    /**
     * Save a setting group.
     *
     * @param  array<string, mixed>  $value
     */
    public static function put(string $key, array $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
