<?php

namespace App\Support;

/**
 * Links that staff type in the admin panel: a path on this site such as
 * /products?cat=bathtubs, or a full web address.
 */
class SiteLink
{
    /**
     * The validation pattern: a path starting with one "/", or an http(s) address.
     */
    public const PATTERN = '#^(/(?![/\\\\])\S*|https?://\S+)$#i';

    /**
     * The address to put in href.
     */
    public static function url(?string $link): ?string
    {
        if (blank($link)) {
            return null;
        }

        return str_starts_with($link, '/') ? url($link) : $link;
    }
}
