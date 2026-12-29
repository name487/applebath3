<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: addresses that sent too many forms, filled in the hidden
     * honeypot field or sent a form too fast, and whether they are blocked.
     */
    public function up(): void
    {
        Schema::create('suspicious_ips', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45)->unique();
            $table->unsignedInteger('hits')->default(0);
            $table->unsignedInteger('recent_hits')->default(0);
            $table->string('last_reason', 40)->nullable();
            $table->string('last_path', 200)->nullable();
            $table->string('user_agent', 300)->nullable();
            $table->json('events')->nullable();
            $table->timestamp('blocked_until')->nullable();
            $table->boolean('blocked_forever')->default(false);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suspicious_ips');
    }
};
