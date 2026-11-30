<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Throwable;

/**
 * Light, resized WebP copies of local images for the front end (hero posters, covers).
 *
 * A 2 MB / 2752px PNG cover becomes ~40–120 KB at the width the screen actually needs, which
 * matters most on weak connections. Variants are generated once (on first use), stored under
 * public/uploads/cache/img and reused; regenerated automatically when the original changes.
 * Anything that cannot be processed (remote URL, missing file, no GD) falls back to the
 * original URL, so a page never breaks because of this.
 */
class ResponsiveImage
{
    private const CACHE_DIR = 'uploads/cache/img';

    /** URL of a WebP copy of $path at most $width px wide (or the original URL on any problem). */
    public static function url(?string $path, int $width, int $quality = 72): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return asset('assets/front/images/misc/1.jpg');
        }
        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        $relative = ltrim($path, '/');
        $source = public_path($relative);
        if (!is_file($source)) {
            return url($relative);
        }

        try {
            $name = substr(md5($relative . '|' . filemtime($source) . '|' . $width . '|' . $quality), 0, 20) . '-' . $width . '.webp';
            $target = public_path(self::CACHE_DIR . '/' . $name);

            if (!is_file($target)) {
                File::ensureDirectoryExists(dirname($target));
                // big originals (photos, AI-generated covers) need room while decoding
                @ini_set('memory_limit', '512M');
                $image = Image::make($source);
                if ($image->width() > $width) {
                    $image->resize($width, null, function ($c) {
                        $c->aspectRatio();
                        $c->upsize();
                    });
                }
                $image->encode('webp', $quality)->save($target);
                $image->destroy();
            }

            return asset(self::CACHE_DIR . '/' . $name);
        } catch (Throwable $e) {
            report($e);
            return url($relative);
        }
    }

    /**
     * The light copy only if it was already generated (admin save / "تجهيز"), otherwise the
     * original — for places that must never wait for an image to be processed (JSON for the player).
     */
    public static function cachedUrl(?string $path, int $width, int $quality = 72): string
    {
        $path = trim((string) $path);
        if ($path === '' || Str::startsWith($path, ['http://', 'https://', '//'])) {
            return self::url($path, $width, $quality);
        }
        $relative = ltrim($path, '/');
        $source = public_path($relative);
        if (!is_file($source)) {
            return url($relative);
        }
        $name = substr(md5($relative . '|' . filemtime($source) . '|' . $width . '|' . $quality), 0, 20) . '-' . $width . '.webp';

        return is_file(public_path(self::CACHE_DIR . '/' . $name)) ? asset(self::CACHE_DIR . '/' . $name) : url($relative);
    }

    /**
     * src + srcset for an <img>: small and large WebP variants; the browser picks by screen size
     * and pixel density.
     *
     * @return array{src:string, srcset:string, small:string}
     */
    public static function set(?string $path, int $small = 640, int $large = 1280): array
    {
        $s = self::url($path, $small);
        $l = self::url($path, $large);

        return [
            'src' => $l,
            'srcset' => $s === $l ? $l : $s . ' ' . $small . 'w, ' . $l . ' ' . $large . 'w',
            'small' => $s,
        ];
    }
}
