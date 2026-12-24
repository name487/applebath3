<?php

use App\Support\CatalogueAdditions;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations: add the shower trays and saunas, with their sub-categories.
     * Only what is missing is added, so running this never changes products already edited.
     * On a new installation the catalogue seeder adds them instead.
     */
    public function up(): void
    {
        CatalogueAdditions::import(database_path('data/shower-trays-and-saunas.json'));
    }

    /**
     * Reverse the migrations. Products are kept: staff may have edited them or they may be in orders.
     */
    public function down(): void
    {
        //
    }
};
