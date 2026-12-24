<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The colours, warranty, care text and option pictures the website's product pages showed
 * before these moved to the admin panel. Used once by the migration for existing products
 * and by the catalogue seeder for products it creates.
 */
class ProductPageDefaults
{
    public const COPPER_CARE = <<<'TEXT'
# Maintenance of copper bathtubs
- Copper is naturally corrosion resistant, so copper bathtubs never rust.
- Each copper bath and brass bath is coated with a lacquer that keeps the finish. Clean it with a non-abrasive, everyday bathroom cleaner and wipe with a soft cloth. The coating is durable and flexible, so it stands up to regular use.
- Surfaces supplied plated with tin or nickel are not coated, because these metals do not oxidise. They need no special care other than cleaning with a non-abrasive cleaner.
# Warnings
- Use a mild detergent or mild soap only. Degreasers, corrosive cleaners, and ammonia or acid-based cleaners can cause damage that cannot be repaired.
- Use a soft cloth only. Never use steel wool or brushes, which scratch the surface.
- Make sure anything you add to the bath water is suitable for a copper bath. For example, never add lemon.
# Scratches
It is not worth trying to repair scratches. Copper scratches easily, and as soon as you repair one another appears. Scratches, dings and dents give a copper bath its own rustic character, and scratches blend into the surface by themselves as copper changes appearance over time.
TEXT;

    /**
     * Apply the defaults to the given products, or to all of them.
     *
     * - Bathtubs and spas carry the standard warranty, except metal (copper and brass) tubs.
     * - Metal tubs have a fixed finish (no colour choice) and the copper care text.
     * - Rio has photos for its option boxes in public/images/variations.
     *
     * @param  list<int>|null  $productIds
     */
    public static function apply(?array $productIds = null): void
    {
        $categories = DB::table('categories')->pluck('slug', 'id');
        $products = DB::table('products')
            ->when($productIds !== null, fn ($query) => $query->whereIn('id', $productIds))
            ->get(['id', 'slug', 'category_id', 'shape']);

        foreach ($products as $product) {
            $isMetal = $product->shape === 'metal';
            $category = $categories[$product->category_id] ?? null;

            DB::table('products')->where('id', $product->id)->update([
                'warranty' => in_array($category, ['bathtubs', 'spas'], true) && ! $isMetal ? 'standard' : 'none',
                'colors' => $isMetal ? '[]' : null,
                'care_text' => $isMetal ? self::COPPER_CARE : null,
                'variation_images' => $product->slug === 'rio' ? self::rioPictures() : null,
            ]);
        }
    }

    private static function rioPictures(): ?string
    {
        $pictures = [];

        foreach (['a', 'a1', 'a2', 'a3', 'b', 'c', 'd', 'e', 'f'] as $box) {
            if (is_file(public_path("images/variations/rio-{$box}.jpg"))) {
                $pictures[$box] = "images/variations/rio-{$box}.jpg";
            }
        }

        return $pictures ? json_encode($pictures) : null;
    }
}
