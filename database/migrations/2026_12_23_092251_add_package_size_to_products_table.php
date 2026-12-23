<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('ship_weight', 6, 2)->nullable()->after('prices');
            $table->unsignedSmallInteger('ship_length')->nullable()->after('ship_weight');
            $table->unsignedSmallInteger('ship_breadth')->nullable()->after('ship_length');
            $table->unsignedSmallInteger('ship_height')->nullable()->after('ship_breadth');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['ship_weight', 'ship_length', 'ship_breadth', 'ship_height']);
        });
    }
};
