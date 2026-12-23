<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Projects and news share this table, told apart by "type".
     * The sample items the pages already showed are added so they look the same
     * until staff replace them.
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('title', 150);
            $table->string('location', 100)->nullable();
            $table->date('published_on')->nullable();
            $table->text('summary')->nullable();
            $table->string('image', 255);
            $table->string('link', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_home')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['type', 'is_active', 'position']);
        });

        $samples = [
            ['project', 'Sample Project: Hotel', 'Add the project name, city and the products supplied.', 'spa'],
            ['project', 'Sample Project: Residence', 'Add the project name, city and the products supplied.', 'classic'],
            ['project', 'Sample Project: Health Club', 'Add the project name, city and the products supplied.', 'pool'],
            ['news', 'Sample News 1', 'Add a short news item about the company or a new product.', 'chill'],
            ['news', 'Sample News 2', 'Add a short news item about an exhibition or event.', 'star'],
            ['news', 'Sample News 3', 'Add a short news item about an offer or announcement.', 'sauna'],
        ];

        foreach ($samples as $index => [$type, $title, $summary, $image]) {
            DB::table('posts')->insert([
                'type' => $type,
                'title' => $title,
                'summary' => $summary,
                'image' => "images/banners/{$image}.webp",
                'published_on' => $type === 'news' ? now()->subDays($index)->toDateString() : null,
                'is_active' => true,
                'show_on_home' => true,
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
        Schema::dropIfExists('posts');
    }
};
