<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalogue;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'slug', 'name', 'category_id', 'shape', 'series', 'sizes', 'images', 'drawing_count',
    'description', 'specs', 'tags', 'prices', 'is_active', 'position',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use FlushesCatalogue, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'series' => '[]',
        'sizes' => '[]',
        'images' => '[]',
        'specs' => '{}',
        'tags' => '[]',
        'prices' => '[]',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'series' => 'array',
            'sizes' => 'array',
            'images' => 'array',
            'specs' => 'array',
            'tags' => 'array',
            'prices' => 'array',
            'drawing_count' => 'integer',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Sub-categories this product was picked for by hand.
     *
     * @return BelongsToMany<Subcategory, $this>
     */
    public function subcategories(): BelongsToMany
    {
        return $this->belongsToMany(Subcategory::class);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /**
     * Whether the product shows "Price on Request" instead of a price.
     */
    public function hasPrice(): bool
    {
        return array_filter($this->prices) !== [];
    }

    /**
     * Whether a unit price sent with an order is one of this product's listed prices,
     * or 0 for a choice shown as "Price on Request".
     */
    public function offersPrice(int $price): bool
    {
        return $price === 0 || in_array($price, array_map('intval', $this->prices), true);
    }
}
