<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Subcategory;
use App\Support\Catalogue;
use App\Support\CatalogueAdditions;
use App\Support\ProductPageDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Imports the catalogue the website shipped with (database/data/catalogue.json).
 *
 * Running it again updates the imported records and adds missing ones; it does not
 * delete anything added in the admin panel.
 */
class CatalogueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/catalogue.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            Setting::put('site', $data['site']);
            Setting::put('shop', $data['shop']);

            foreach ($data['coupons'] as $coupon) {
                Coupon::updateOrCreate(['code' => $coupon['code']], $coupon);
            }

            $categories = [];

            foreach ($data['categories'] as $category) {
                $categories[$category['slug']] = Category::updateOrCreate(['slug' => $category['slug']], $category)->id;
            }

            $products = [];

            $created = [];

            foreach ($data['products'] as $product) {
                $attributes = collect($product)->except(['category'])->all();
                $attributes['category_id'] = $categories[$product['category']];
                $model = Product::updateOrCreate(['slug' => $product['slug']], $attributes);
                $products[$product['slug']] = $model->id;

                if ($model->wasRecentlyCreated) {
                    $created[] = $model->id;
                }
            }

            ProductPageDefaults::apply($created);

            foreach ($data['subcategories'] as $subcategory) {
                $attributes = collect($subcategory)->except(['category', 'products'])->all();
                $attributes['category_id'] = $categories[$subcategory['category']];
                $model = Subcategory::updateOrCreate(['slug' => $subcategory['slug']], $attributes);
                $model->products()->sync(array_map(fn (string $slug): int => $products[$slug], $subcategory['products']));
            }
        });

        CatalogueAdditions::import(database_path('data/shower-trays-and-saunas.json'));
        CatalogueAdditions::import(database_path('data/accessories-and-steam-rooms.json'));

        Catalogue::flush();
    }
}
