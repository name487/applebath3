<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The option sets the website had in public/js/config.js are
     * added from database/data/option-sets.json, so product pages stay the same.
     */
    public function up(): void
    {
        Schema::create('option_sets', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('display_name', 120);
            $table->string('box_title', 60)->nullable();
            $table->string('layout', 20)->default('list');
            $table->string('intro_title', 150)->nullable();
            $table->text('intro_text')->nullable();
            $table->json('options');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        $sets = json_decode(file_get_contents(database_path('data/option-sets.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($sets as $set) {
            DB::table('option_sets')->insert([
                ...$set,
                'options' => json_encode($set['options'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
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
        Schema::dropIfExists('option_sets');
    }
};
