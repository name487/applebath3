<?php

use App\Models\Product;
use App\Models\Subcategory;
use App\Support\Catalogue;
use App\Support\CatalogueAdditions;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations: add the Bathtub Accessories category, the steam cabins and the
     * shower enclosures, and bring the shower trays in line with the July 2026 price list.
     * Only what is missing or still unchanged is touched, so edits made in the admin panel
     * are kept. On a new installation the catalogue seeder adds all of this instead.
     */
    public function up(): void
    {
        CatalogueAdditions::import(database_path('data/accessories-and-steam-rooms.json'));

        $trays = [
            'square-shower-tray' => ['from' => [14500, 16500, 21500], 'to' => [19800, 21600, 28800]],
            'rectangular-shower-tray' => ['from' => [18500], 'to' => [26100]],
            'quadrant-shower-tray' => ['from' => [15500, 17500], 'to' => [19800, 21600]],
        ];

        foreach ($trays as $slug => $prices) {
            $product = Product::where('slug', $slug)->first();

            if ($product && in_array($product->prices, [[], $prices['from']], true)) {
                $product->update(['prices' => $prices['to']]);
            }
        }

        $rectangular = Product::where('slug', 'rectangular-shower-tray')->first();
        if ($rectangular && $rectangular->sizes === [['mm' => '1200 x 1200']]) {
            $rectangular->update(['sizes' => [['mm' => '1200 x 900 x 150']]]);
        }

        // Bathtub accessories now have their own category: drop the empty placeholder under Bathtubs.
        Subcategory::whereHas('category', fn ($query) => $query->where('slug', 'bathtubs'))
            ->where('slug', 'accessories')
            ->get()
            ->filter(fn (Subcategory $sub): bool => $sub->products()->doesntExist() && ! $sub->match_shapes && ! $sub->match_series)
            ->each->delete();

        Catalogue::flush();
    }

    /**
     * Reverse the migrations. Products are kept: staff may have edited them or they may be in orders.
     */
    public function down(): void
    {
        //
    }
};
