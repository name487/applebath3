<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: a comparison table staff fill in for a product, used instead of
     * the one built from the option set.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('comparison')->nullable()->after('show_comparison');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('comparison');
        });
    }
};
