<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'customer_id', 'reference', 'name', 'phone', 'email', 'company', 'address', 'city', 'state', 'pin', 'gstin',
    'details', 'items', 'bill', 'total', 'ip_address', 'status', 'admin_notes',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'new',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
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

    /**
     * The customer account this was sent from, if any.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
