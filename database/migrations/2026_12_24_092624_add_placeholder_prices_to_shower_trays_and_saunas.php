<?php

use App\Models\Product;
use App\Support\Catalogue;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations: give the shower trays and saunas placeholder prices, one for each
     * size. Only products that still have no price are changed, so prices entered in the
     * admin panel are kept.
     */
    public function up(): void
    {
        $prices = json_decode((string) file_get_contents(database_path('data/shower-trays-and-saunas-prices.json')), true);

        foreach ($prices as $slug => $list) {
            $product = Product::where('slug', $slug)->first();

            if ($product && $product->prices === []) {
                $product->update(['prices' => $list]);
            }
        }

        Catalogue::flush();
    }

    /**
     * Reverse the migrations. Prices are kept: they may have been edited since.
     */
    public function down(): void
    {
        //
    }
};
