<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores images uploaded in the admin panel under public/images/uploads.
 */
class ImageUploader
{
    /**
     * Save an upload and return its path relative to public/, e.g. images/uploads/products/rio-k3j9.webp.
     */
    public static function store(UploadedFile $file, string $folder, string $name): string
    {
        $filename = Str::slug($name).'-'.Str::lower(Str::random(6)).'.'.strtolower($file->extension());
        $path = $file->storeAs($folder, $filename, 'site_images');

        return 'images/uploads/'.$path;
    }

    /**
     * Delete a file uploaded in the admin panel. Files that came with the website are kept.
     */
    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'images/uploads/')) {
            Storage::disk('site_images')->delete(Str::after($path, 'images/uploads/'));
        }
    }
}
