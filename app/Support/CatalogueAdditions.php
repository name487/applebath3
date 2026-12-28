<?php

namespace App\Support;

use App\Models\Category;
use App\Models\OptionSet;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Support\Facades\DB;

/**
 * Adds categories, option sets, sub-categories and products from a data file, such as
 * database/data/shower-trays-and-saunas.json. Only what is missing is added, matched by
 * web address (slug): anything staff have already edited is never changed. Items whose
 * category does not exist are skipped.
 */
class CatalogueAdditions
{
    /**
     * @return array{categories: int, option_sets: int, subcategories: int, products: int} how many were added
     */
    public static function import(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $added = ['categories' => 0, 'option_sets' => 0, 'subcategories' => 0, 'products' => 0];

        if (! Category::exists()) {
            return $added;
        }

        DB::transaction(function () use ($data, &$added): void {
            foreach ($data['categories'] ?? [] as $category) {
                if (! Category::where('slug', $category['slug'])->exists()) {
                    Category::create([...$category, 'position' => (int) Category::max('position') + 1]);
                    $added['categories']++;
                }
            }

            foreach ($data['option_sets'] ?? [] as $set) {
                if (! OptionSet::where('slug', $set['slug'])->exists()) {
                    OptionSet::create([...$set, 'position' => (int) OptionSet::max('position') + 1]);
                    $added['option_sets']++;
                }
            }

            $categories = Category::pluck('id', 'slug');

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
