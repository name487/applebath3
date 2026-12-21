<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'reference', 'name', 'phone', 'email', 'company', 'address', 'city', 'state', 'pin', 'gstin',
    'details', 'items', 'bill', 'total', 'ip_address',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'items' => 'array',
            'bill' => 'array',
            'total' => 'integer',
        ];
    }

    /**
     * Generate an unused order reference such as ABT-20261221-K7Q2.
     */
    public static function newReference(): string
    {
        do {
            $reference = 'ABT-'.now(config('shop.timezone'))->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
