<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: every call to Shiprocket and every webhook from it, for checking
     * what was sent and answered.
     */
    public function up(): void
    {
        Schema::create('shiprocket_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 10)->default('out');
            $table->string('method', 10);
            $table->string('endpoint', 200);
            $table->json('request')->nullable();
            $table->unsignedSmallInteger('status')->nullable();
            $table->longText('response')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shiprocket_logs');
    }
};
