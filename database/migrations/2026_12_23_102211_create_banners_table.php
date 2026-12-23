<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The four slides the home page already had are added.
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('label', 60)->nullable();
            $table->string('heading', 120);
            $table->string('text', 250)->nullable();
            $table->string('button_text', 40)->nullable();
            $table->string('button_link', 255)->nullable();
            $table->string('image', 255);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });

        $slides = [
            ['Avivo Bathtubs', 'The Purest Form of Bathing Luxury', 'Built-in, corner, round and free standing acrylic bathtubs.', '/products?cat=bathtubs', 'hero-1'],
            ['A Series Hydrotherapy', 'Design Your Own Hydromassage', 'Three packages: A1, A2 and A3.', '/products?cat=bathtubs&sub=built-in', 'hero-4'],
            ['Free Standing', 'Rich and Modern', 'Quality for perfection, in 100% virgin acrylic.', '/products?cat=bathtubs&sub=free-standing', 'hero-3'],
            ['Corner and Round', 'Bathtubs for Signature Spaces', 'From 4 ft corner tubs to 6 ft round tubs.', '/products?cat=bathtubs&sub=round', 'hero-2'],
        ];

        foreach ($slides as $index => [$label, $heading, $text, $link, $image]) {
            DB::table('banners')->insert([
                'label' => $label,
                'heading' => $heading,
                'text' => $text,
                'button_text' => 'Shop Now',
                'button_link' => $link,
                'image' => "images/banners/{$image}.webp",
                'is_active' => true,
                'position' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
