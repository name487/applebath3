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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 20)->default('new')->after('total')->index();
            $table->text('admin_notes')->nullable()->after('status');
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('status', 20)->default('new')->after('page')->index();
            $table->text('admin_notes')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['status', 'admin_notes']);
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['status', 'admin_notes']);
        });
    }
};
