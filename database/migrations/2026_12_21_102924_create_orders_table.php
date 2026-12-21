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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->string('name', 80);
            $table->string('phone', 20);
            $table->string('email', 100);
            $table->string('company', 100)->nullable();
            $table->string('address', 200);
            $table->string('city', 60);
            $table->string('state', 60);
            $table->string('pin', 10);
            $table->string('gstin', 15)->nullable();
            $table->json('details');
            $table->json('items');
            $table->json('bill')->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
