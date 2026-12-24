<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Support\Facades\DB;

/**
 * Adds products and sub-categories from a data file, such as
 * database/data/shower-trays-and-saunas.json. Only what is missing is added, matched by
 * web address (slug): products and sub-categories staff have already edited are never
 * changed. Items whose category does not exist yet are skipped.
 */
class CatalogueAdditions
{
    /**
     * @return array{subcategories: int, products: int} how many were added
     */
    public static function import(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $categories = Category::pluck('id', 'slug');
        $added = ['subcategories' => 0, 'products' => 0];

        if ($categories->isEmpty()) {
            return $added;
        }

        DB::transaction(function () use ($data, $categories, &$added): void {
            foreach ($data['subcategories'] ?? [] as $subcategory) {
                $categoryId = $categories[$subcategory['category']] ?? null;

                if (! $categoryId || Subcategory::where('slug', $subcategory['slug'])->exists()) {
                    continue;
                }

                Subcategory::create([
                    ...collect($subcategory)->except(['category', 'products'])->all(),
                    'category_id' => $categoryId,
                    'position' => (int) Subcategory::where('category_id', $categoryId)->max('position') + 1,
                ]);
                $added['subcategories']++;
            }

            $position = (int) Product::max('position');

            foreach ($data['products'] ?? [] as $product) {
                $categoryId = $categories[$product['category']] ?? null;

                if (! $categoryId || Product::where('slug', $product['slug'])->exists()) {
                    continue;
                }

                Product::create([
                    ...collect($product)->except(['category'])->all(),
                    'category_id' => $categoryId,
                    'position' => ++$position,
                    'is_active' => true,
                ]);
                $added['products']++;
            }
        });

        Catalogue::flush();

        return $added;
    }
}
