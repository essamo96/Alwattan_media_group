<?php

namespace App\Support;

use App\Models\MediaItem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

/**
 * Branded 1200×630 social preview (og:image) for a digital media item:
 * blurred cover backdrop, the cover in front, a play badge, the logo and a brand stripe.
 * Text is left to the og:title / og:description tags — GD cannot shape Arabic glyphs.
 * Files are cached in public/uploads/og and regenerated when the cover or item changes.
 */
class MediaShareImage
{
    private const W = 1200;
    private const H = 630;
    private const VERSION = 'v2';

    /** Absolute URL of the preview image (falls back to the site logo). */
    public static function urlFor(MediaItem $item): string
    {
        $fallback = asset('assets/front/images/mediagrope.png');

        try {
            $source = self::localSource($item->thumbnail);
            $key = substr(md5(implode('|', [
                (string) $item->thumbnail,
                $source ? (string) @filemtime($source) : '',
                optional($item->updated_at)->timestamp,
                self::VERSION,
            ])), 0, 12);

            $relative = 'uploads/og/media_' . $item->id . '_' . $key . '.jpg';
            $absolute = public_path($relative);

            if (!is_file($absolute)) {
                MediaUpload::ensureDir('uploads/og');
                foreach (glob(public_path('uploads/og/media_' . $item->id . '_*.jpg')) ?: [] as $old) {
                    @unlink($old);
                }
                self::render($source, $absolute);
            }

            return asset($relative);
        } catch (Throwable $e) {
            report($e);
            return $fallback;
        }
    }

    /** Local cover file inside public/ (remote URLs are not fetched). */
    private static function localSource(?string $thumbnail): ?string
    {
        if (!$thumbnail || Str::startsWith($thumbnail, ['http://', 'https://'])) {
            return null;
        }
        $real = realpath(public_path(ltrim(str_replace('\\', '/', $thumbnail), '/')));
        $public = realpath(public_path());
        if ($real === false || $public === false || !is_file($real)) {
            return null;
        }
        return str_starts_with(str_replace('\\', '/', $real), str_replace('\\', '/', $public) . '/') ? $real : null;
    }

    private static function render(?string $source, string $target): void
    {
        $canvas = imagecreatetruecolor(self::W, self::H);
        imagealphablending($canvas, true);

        $cover = $source ? @imagecreatefromstring((string) File::get($source)) : false;

        if ($cover) {
            self::drawBackdrop($canvas, $cover);
            self::drawForeground($canvas, $cover);
            imagedestroy($cover);
        } else {
            self::drawGradient($canvas);
        }

        self::drawPlayBadge($canvas);
        self::drawLogo($canvas);
        self::drawBrandStripe($canvas);

        imagejpeg($canvas, $target, 86);
        imagedestroy($canvas);
    }

    /** Cover-fit, heavily blurred and darkened copy of the image as the backdrop. */
    private static function drawBackdrop($canvas, $cover): void
    {
        [$sw, $sh] = [imagesx($cover), imagesy($cover)];
        $scale = max(self::W / $sw, self::H / $sh);
        $cw = (int) ceil(self::W / $scale);
        $ch = (int) ceil(self::H / $scale);
        $sx = (int) max(0, ($sw - $cw) / 2);
        $sy = (int) max(0, ($sh - $ch) / 2);

        // downscale → blur → upscale: a cheap, strong blur
        $small = imagecreatetruecolor(60, 32);
        imagecopyresampled($small, $cover, 0, 0, $sx, $sy, 60, 32, $cw, $ch);
        for ($i = 0; $i < 4; $i++) {
            imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        }
        imagecopyresampled($canvas, $small, 0, 0, 0, 0, self::W, self::H, 60, 32);
        imagedestroy($small);

        // navy tint for contrast with the foreground and logo
        imagefilledrectangle($canvas, 0, 0, self::W, self::H, imagecolorallocatealpha($canvas, 12, 26, 66, 45));
    }

    /** The cover itself, contain-fit and centred, with a soft shadow. */
    private static function drawForeground($canvas, $cover): void
    {
        [$sw, $sh] = [imagesx($cover), imagesy($cover)];
        $maxW = 1000;
        $maxH = 500;
        $scale = min($maxW / $sw, $maxH / $sh);
        $w = (int) round($sw * $scale);
        $h = (int) round($sh * $scale);
        $x = (int) ((self::W - $w) / 2);
        $y = (int) ((self::H - $h) / 2) - 6;

        for ($i = 14; $i > 0; $i -= 2) {
            imagefilledrectangle($canvas, $x - $i + 6, $y - $i + 12, $x + $w + $i + 6, $y + $h + $i + 12,
                imagecolorallocatealpha($canvas, 0, 0, 0, 118));
        }
        imagecopyresampled($canvas, $cover, $x, $y, 0, 0, $w, $h, $sw, $sh);
    }

    /** Brand gradient (#0f2747 → #213478 → #0077ff) when there is no cover. */
    private static function drawGradient($canvas): void
    {
        $stops = [[15, 39, 71], [33, 52, 120], [0, 119, 255]];
        for ($x = 0; $x < self::W; $x++) {
            $t = $x / (self::W - 1);
            [$a, $b, $u] = $t < 0.6 ? [$stops[0], $stops[1], $t / 0.6] : [$stops[1], $stops[2], ($t - 0.6) / 0.4];
            $color = imagecolorallocate($canvas,
                (int) ($a[0] + ($b[0] - $a[0]) * $u),
                (int) ($a[1] + ($b[1] - $a[1]) * $u),
                (int) ($a[2] + ($b[2] - $a[2]) * $u));
            imageline($canvas, $x, 0, $x, self::H, $color);
        }
    }

    private static function drawPlayBadge($canvas): void
    {
        $cx = (int) (self::W / 2);
        $cy = (int) (self::H / 2) - 6;
        imagefilledellipse($canvas, $cx, $cy, 150, 150, imagecolorallocatealpha($canvas, 255, 255, 255, 90));
        imagefilledellipse($canvas, $cx, $cy, 116, 116, imagecolorallocatealpha($canvas, 255, 255, 255, 8));
        // triangle nudged right so it looks optically centred
        imagefilledpolygon($canvas, [$cx - 16, $cy - 26, $cx - 16, $cy + 26, $cx + 30, $cy],
            imagecolorallocate($canvas, 33, 52, 120));
    }

    private static function drawLogo($canvas): void
    {
        $logoPath = public_path('assets/front/images/mediagrope.png');
        $logo = is_file($logoPath) ? @imagecreatefrompng($logoPath) : false;
        if (!$logo) {
            return;
        }
        $h = 92;
        $w = (int) round(imagesx($logo) * $h / imagesy($logo));
        $d = max($w, $h) + 30;
        imagefilledellipse($canvas, 40 + (int) ($w / 2), 34 + (int) ($h / 2), $d, $d,
            imagecolorallocatealpha($canvas, 255, 255, 255, 25));
        imagecopyresampled($canvas, $logo, 40, 34, 0, 0, $w, $h, imagesx($logo), imagesy($logo));
        imagedestroy($logo);
    }

    private static function drawBrandStripe($canvas): void
    {
        for ($x = 0; $x < self::W; $x++) {
            $t = $x / (self::W - 1);
            $color = imagecolorallocate($canvas, (int) (0 + 33 * $t), (int) (119 - 67 * $t), (int) (255 - 135 * $t));
            imageline($canvas, $x, self::H - 10, $x, self::H, $color);
        }
    }
}
