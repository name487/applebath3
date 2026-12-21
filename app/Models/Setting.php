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

        return array_replace_recursive(config("shop.defaults.{$key}", []), $stored);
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
