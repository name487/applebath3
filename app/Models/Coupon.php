<?php

namespace App\Models;

use App\Enums\CouponType;
use App\Models\Concerns\FlushesCatalogue;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'type', 'amount', 'min_subtotal', 'is_active'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use FlushesCatalogue, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'amount' => 'integer',
            'min_subtotal' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Coupon>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Rupees off a subtotal, using the same rounding as the checkout page.
     */
    public function discountOn(int $subtotal): int
    {
        $discount = $this->type === CouponType::Flat ? $this->amount : (int) round($subtotal * $this->amount / 100);

        return min($subtotal, $discount);
    }
}
