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
    'slug', 'sku', 'name', 'category_id', 'shape', 'series', 'sizes', 'images', 'drawing_count',
    'description', 'specs', 'tags', 'prices', 'is_active', 'position',
    'ship_weight', 'ship_length', 'ship_breadth', 'ship_height', 'hsn_code', 'gst_rate',
    'colors', 'warranty', 'warranty_lines', 'care_text', 'variation_images',
    'details_text', 'faq', 'show_comparison', 'comparison', 'pick_size',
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
            'ship_weight' => 'float',
            'gst_rate' => 'float',
            'colors' => 'array',
            'variation_images' => 'array',
            'faq' => 'array',
            'show_comparison' => 'boolean',
            'comparison' => 'array',
            'pick_size' => 'boolean',
            'ship_length' => 'integer',
            'ship_breadth' => 'integer',
            'ship_height' => 'integer',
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
     * The packed size for the courier: kilograms and centimetres. Sizes not set on the
     * product come from config('services.shiprocket.default_package').
     *
     * @return array{weight: float, length: int, breadth: int, height: int}
     */
    public function packageSize(): array
    {
        $default = config('services.shiprocket.default_package');

        return [
            'weight' => (float) ($this->ship_weight ?: $default['weight']),
            'length' => (int) ($this->ship_length ?: $default['length']),
            'breadth' => (int) ($this->ship_breadth ?: $default['breadth']),
            'height' => (int) ($this->ship_height ?: $default['height']),
        ];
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

    /**
     * The photo of what a customer picked: the option picture of a chosen option (such as
     * the A4 package or the matt black finish) when the product has one, else the main photo.
     *
     * @param  string  $options  The choices as an order or cart line lists them, e.g. "Ivory, A4".
     */
    public function pictureFor(string $options): ?string
    {
        $picked = array_map('trim', explode(',', $options));
        $pictures = $this->variation_images ?? [];

        if ($pictures !== [] && $this->series) {
            foreach (OptionSet::whereIn('slug', $this->series)->get() as $set) {
                foreach ($set->options as $option) {
                    $key = OptionSet::boxKey($option['box'] ?: $option['name']);

                    if (in_array($option['name'], $picked, true) && isset($pictures[$key]) && is_file(public_path($pictures[$key]))) {
                        return $pictures[$key];
                    }
                }
            }
        }

        return $this->images[0] ?? null;
    }
}
