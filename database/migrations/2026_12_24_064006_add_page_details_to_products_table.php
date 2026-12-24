<?php

use App\Support\ProductPageDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Colours, warranty, care text and option pictures move from the
     * page's code to each product, with the values the website showed so far.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('colors')->nullable()->after('prices');
            $table->string('warranty', 20)->default('none')->after('colors');
            $table->text('warranty_lines')->nullable()->after('warranty');
            $table->text('care_text')->nullable()->after('warranty_lines');
            $table->json('variation_images')->nullable()->after('care_text');
        });

        ProductPageDefaults::apply();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['colors', 'warranty', 'warranty_lines', 'care_text', 'variation_images']);
        });
    }
};
