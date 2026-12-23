<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The certificate the website already showed is added, so the
     * pages look the same until staff change it in the admin panel.
     */
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('image', 255);
            $table->string('pdf', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_home')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });

        DB::table('certificates')->insert([
            'title' => 'ISO 9001:2015 Quality Management System',
            'description' => 'Certified by Toris Management Pvt. Ltd. Certificate No. 1128Q706826, valid until 27 November 2027.',
            'image' => 'images/certificates/iso-9001.jpg',
            'pdf' => 'images/certificates/iso-9001-certificate.pdf',
            'is_active' => true,
            'show_on_home' => true,
            'position' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
