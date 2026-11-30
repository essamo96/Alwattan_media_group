<?php

namespace App\Support;

use App\Jobs\ProcessEncryptedMediaJob;
use App\Models\MediaItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Brings uploaded media up to the fast-start format: exact 4s chunks, adaptive qualities
 * including a light 240p one for weak connections, plus light WebP posters.
 *
 * Used by the admin buttons ("تجهيز للتشغيل السريع") — the server is deployed over FTP, so it
 * may have no shell — and by `php artisan media:rebuild-hls`.
 * Videos encrypted earlier are rebuilt from their own encrypted chunks (decrypted and joined
 * losslessly) and stay encrypted. Each video keeps playing from its current version until the
 * new one is complete; a failure never takes it offline.
 */
class MediaOptimizer
{
    /** Whether re-processing would make this item start faster / survive weak connections. */
    public static function needsOptimizing(MediaItem $item): bool
    {
        if ($item->source_type !== 'upload' || $item->status !== 'published') {
            return false;
        }

        $entry = (string) $item->hls_playlist_path;
        if ($entry === '') {
            return $item->hasDirectFile(); // plays from the whole original file: chunk it
        }
        if ($item->media_type === 'audio') {
            return false; // audio chunks are already light
        }

        $disk = Storage::disk('private');
        if (!$disk->exists($entry)) {
            return false;
        }
        $content = $disk->get($entry);
        if (!str_contains($content, '#EXT-X-STREAM-INF')) {
            return true; // one quality, irregular chunks (older processing)
        }

        // adaptive, but without the light quality for weak connections
        preg_match_all('/RESOLUTION=(\d+)x(\d+)/', $content, $m, PREG_SET_ORDER);
        if (!$m) {
            return false;
        }
        $lowestShort = min(array_map(fn ($r) => min((int) $r[1], (int) $r[2]), $m));
        $lightest = min(array_map('intval', array_keys((array) config('digital_media.hls_renditions', [240 => 400]))));

        return $lowestShort > $lightest + 16;
    }

    /** @return \Illuminate\Support\Collection<int, MediaItem> */
    public static function pending()
    {
        return MediaItem::where('source_type', 'upload')
            ->where('status', 'published')
            ->orderBy('id')
            ->get()
            ->filter(fn ($item) => self::needsOptimizing($item))
            ->values();
    }

    /**
     * Re-process one item.
     *
     * @return array{ok:bool, message:string, before:string, after:string}
     */
    public static function optimize(MediaItem $item): array
    {
        $before = self::describe($item);

        if ($problem = ProcessEncryptedMediaJob::environmentProblem()) {
            return ['ok' => false, 'message' => $problem, 'before' => $before, 'after' => $before];
        }

        // one run per item at a time (double click, two admins, the command and a button…)
        $lock = Cache::lock('media-optimize-' . $item->id, 3 * 3600);
        if (!$lock->get()) {
            return ['ok' => false, 'message' => 'هذا الفيديو قيد التجهيز حالياً.', 'before' => $before, 'after' => $before];
        }

        @set_time_limit(0);
        @ignore_user_abort(true);

        // keep each item's protection: encrypted stays encrypted; a never-chunked original
        // follows the current site setting
        $encrypt = !empty($item->encryption_key_path)
            || (empty($item->hls_playlist_path) && MediaPlayback::encryptionEnabled());

        $extracted = null;
        try {
            $disk = Storage::disk('private');
            if (!$item->hasDirectFile() || !$disk->exists($item->raw_file_path)) {
                // the original was deleted after encryption: rebuild it from the current chunks
                $extracted = ProcessEncryptedMediaJob::rebuildSourceFromHls($item);
                $item->update(['raw_file_path' => $extracted]);
            }

            ProcessEncryptedMediaJob::dispatchSync($item->id, $encrypt, true);
            $item->refresh();

            if ($item->processing_error) {
                throw new \RuntimeException($item->processing_error);
            }

            if ($item->thumbnail) {
                ResponsiveImage::set($item->thumbnail); // light posters ready before visitors ask
            }

            return ['ok' => true, 'message' => 'تم تجهيز الفيديو للتشغيل السريع.', 'before' => $before, 'after' => self::describe($item)];
        } catch (Throwable $e) {
            $item->refresh();
            // a temporary rebuilt original must not linger as a "direct file"
            if ($extracted && $item->raw_file_path === $extracted) {
                Storage::disk('private')->delete($extracted);
                $item->update(['raw_file_path' => null]);
            }
            return [
                'ok' => false,
                'message' => 'تعذّر التجهيز، والفيديو ما زال يعمل بنسخته الحالية: ' . mb_substr($e->getMessage(), 0, 1200),
                'before' => $before,
                'after' => self::describe($item),
            ];
        } finally {
            $lock->release();
        }
    }

    /** e.g. "3 جودات (240p–576p)، مقاطع 4 ث، أول مقطع 180 KB، مشفّر" */
    public static function describe(MediaItem $item): string
    {
        $disk = Storage::disk('private');
        $entry = (string) $item->hls_playlist_path;
        if ($entry === '' || !$disk->exists($entry)) {
            return $item->hasDirectFile() ? 'ملف أصلي كامل (بدون مقاطع)' : 'لا يوجد ملف قابل للتشغيل';
        }

        $content = $disk->get($entry);
        $media = $entry;
        $qualities = '1 جودة';
        if (str_contains($content, '#EXT-X-STREAM-INF')) {
            preg_match_all('/RESOLUTION=(\d+)x(\d+)[^\n]*\r?\n(\S+)/', $content, $m, PREG_SET_ORDER);
            if ($m) {
                $shorts = array_map(fn ($r) => min((int) $r[1], (int) $r[2]), $m);
                $low = array_search(min($shorts), $shorts, true);
                $media = dirname($entry) . '/' . $m[$low][3]; // the chunk a weak connection starts with
                $qualities = count($m) . ' جودات (' . min($shorts) . 'p–' . max($shorts) . 'p)';
            }
        }
        if (!$disk->exists($media)) {
            return 'قائمة المقاطع غير مكتملة';
        }

        $text = $disk->get($media);
        preg_match('/#EXT-X-TARGETDURATION:(\d+)/', $text, $target);
        preg_match('/#EXTINF:[\d.]+,\s*\r?\n(\S+)/', $text, $first);
        $firstPath = isset($first[1]) ? dirname($media) . '/' . $first[1] : null;
        $firstKb = $firstPath && $disk->exists($firstPath) ? round($disk->size($firstPath) / 1024) . ' KB' : '?';

        return $qualities
            . '، مقاطع حتى ' . ($target[1] ?? '?') . ' ث'
            . '، أول مقطع ' . $firstKb
            . ($item->encryption_key_path ? '، مشفّر' : '، غير مشفّر');
    }
}
