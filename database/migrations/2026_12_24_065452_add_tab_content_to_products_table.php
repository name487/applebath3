<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: content for the product page tabs, set on each product.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('details_text')->nullable()->after('description');
            $table->json('faq')->nullable()->after('care_text');
            $table->boolean('show_comparison')->default(true)->after('faq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['details_text', 'faq', 'show_comparison']);
        });
    }
};
