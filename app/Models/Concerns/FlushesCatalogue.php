<?php

namespace App\Models\Concerns;

use App\Support\Catalogue;

/**
 * Clears the cached catalogue whenever a model the website reads is saved or deleted.
 */
trait FlushesCatalogue
{
    public static function bootFlushesCatalogue(): void
    {
        static::saved(fn () => Catalogue::flush());
        static::deleted(fn () => Catalogue::flush());
    }
}
