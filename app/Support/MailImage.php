<?php

namespace App\Support;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Pictures inside emails. They are attached to the email itself (cid:), so they show in
 * Gmail and Outlook even when the website runs on 127.0.0.1 or is not reachable.
 * WebP and large pictures are turned into small JPEGs first, which every mail app shows.
 */
class MailImage
{
    /**
     * The src for an <img> in an email, or null when the file is missing.
     *
     * @param  string  $path  A path inside public/, such as images/avivo/rio.webp, or a full web address.
     */
    public static function src(?Message $message, ?string $path, int $width = 240): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $file = public_path(ltrim($path, '/'));

        if (! is_file($file)) {
            return null;
        }

        if (! $message) {
            return asset($path);
        }

        try {
            $jpeg = self::thumbnail($file, $width);

            return $jpeg
                ? $message->embedData($jpeg, pathinfo($file, PATHINFO_FILENAME).'.jpg', 'image/jpeg')
                : $message->embed($file);
        } catch (Throwable $exception) {
            report($exception);

            return asset($path);
        }
    }

    /**
     * A picture written into the page itself (data: address), for PDFs, or null when the
     * file is missing. Large and WebP pictures become a small JPEG first.
     *
     * @param  string|null  $path  A path inside public/, such as images/avivo/rio.webp.
     */
    public static function dataUri(?string $path, int $width = 120): ?string
    {
        $file = blank($path) ? null : public_path(ltrim((string) $path, '/'));

        if (! $file || ! is_file($file)) {
            return null;
        }

        try {
            $jpeg = self::thumbnail($file, $width);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        if ($jpeg) {
            return 'data:image/jpeg;base64,'.base64_encode($jpeg);
        }

        $type = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'jpg', 'jpeg' => 'image/jpeg',
            default => null,
        };

        return $type ? "data:{$type};base64,".base64_encode((string) file_get_contents($file)) : null;
    }

    /**
     * A JPEG copy at most $width pixels wide (kept in storage/framework/cache/mail-images),
     * or null to send the original file as it is (PNG and small JPEG pictures).
     */
    private static function thumbnail(string $file, int $width): ?string
    {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        [$originalWidth] = @getimagesize($file) ?: [0];

        if (in_array($extension, ['png', 'gif'], true) || ($extension === 'jpg' && $originalWidth <= $width * 2)) {
            return null;
        }

        $cache = storage_path('framework/cache/mail-images/'.md5($file.'|'.filemtime($file).'|'.$width).'.jpg');

        if (is_file($cache)) {
            return File::get($cache);
        }

        $image = match ($extension) {
            'webp' => @imagecreatefromwebp($file),
            'jpg', 'jpeg' => @imagecreatefromjpeg($file),
            default => false,
        };

        if (! $image) {
            return null;
        }

        $target = $width * 2;
        $height = (int) round(imagesy($image) * $target / max(1, imagesx($image)));
        $resized = imagecreatetruecolor($target, $height);
        imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $target, $height, imagesx($image), imagesy($image));

        ob_start();
        imagejpeg($resized, null, 82);
        $jpeg = (string) ob_get_clean();

        File::ensureDirectoryExists(dirname($cache));
        File::put($cache, $jpeg);

        return $jpeg;
    }
}
