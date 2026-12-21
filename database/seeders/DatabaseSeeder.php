<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Staff accounts are not seeded: create them with php artisan admin:create.
     */
    public function run(): void
    {
        $this->call(CatalogueSeeder::class);
    }
}
