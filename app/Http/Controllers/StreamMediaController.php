<?php

namespace App\Http\Controllers;

use App\Models\MediaItem;
use App\Support\MediaPlayback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamMediaController extends Controller
{
    /**
     * Issue short-lived signed URLs for playlist / segment / key.
     */
    public function issue(Request $request, $id)
    {
        $item = MediaItem::where('id', $id)
            ->where('status', 'published')
            ->where('source_type', 'upload')
            ->firstOrFail();

        if (!$item->hls_playlist_path) {
            abort(404);
        }

        $ttl = now()->addSeconds((int) config('digital_media.stream_url_ttl', 300));

        return response()->json([
            'playlist' => URL::temporarySignedRoute('stream.media.playlist', $ttl, ['id' => $item->id]),
            'key' => URL::temporarySignedRoute('stream.media.key', $ttl, ['id' => $item->id]),
            'expires_at' => $ttl->toIso8601String(),
        ]);
    }

    /**
     * Entry playlist: the master playlist (several qualities) for videos processed with
     * adaptive chunks, or a single media playlist for older / audio items. Every reference
     * inside is rewritten to a signed URL.
     */
    public function playlist(Request $request, $id)
    {
        $item = $this->publishedItem($id);
        $disk = Storage::disk('private');
        $path = $item->hls_playlist_path;

        if (!$path || !$disk->exists($path)) {
            abort(404);
        }

        return $this->playlistResponse($this->rewritePlaylist($item, $disk->get($path), ''));
    }

    /**
     * A file inside the item's HLS folder: a quality's playlist (v0/index.m3u8) or a chunk
     * (seg_00000.ts / v0/seg_00000.ts). Only these names are accepted.
     */
    public function asset(Request $request, $id, $path)
    {
        $item = $this->publishedItem($id);
        if (!preg_match('#^(v\d{1,2}/)?(index\.m3u8|seg_\d{5}\.ts)$#', (string) $path)) {
            abort(404);
        }

        $disk = Storage::disk('private');
        $relative = $this->baseDir($item) . '/' . $path;
        if (!$disk->exists($relative)) {
            abort(404);
        }

        if (str_ends_with($path, '.m3u8')) {
            $prefix = str_contains($path, '/') ? dirname($path) . '/' : '';
            return $this->playlistResponse($this->rewritePlaylist($item, $disk->get($relative), $prefix));
        }

        return $this->streamFile($disk->path($relative), 'video/mp2t', true);
    }

    /** Folder of the item's current HLS output (versioned build folder or legacy hls/{id}). */
    private function baseDir(MediaItem $item): string
    {
        $dir = dirname((string) $item->hls_playlist_path);
        return ($dir === '.' || $dir === '') ? 'hls/' . $item->id : $dir;
    }

    /**
     * Turn relative names into signed URLs. The playlist link itself is short-lived (5 min to
     * start watching), but hls.js requests qualities, the key and chunks progressively while the
     * video plays (and again when switching quality): those stay valid for the whole viewing.
     */
    private function rewritePlaylist(MediaItem $item, string $content, string $prefix): string
    {
        $baseTtl = (int) config('digital_media.stream_url_ttl', 300);
        $viewing = (int) $item->duration > 0
            ? (int) $item->duration + $baseTtl * 2
            : (int) config('digital_media.file_url_ttl', 14400);
        $ttl = now()->addSeconds(max($baseTtl, $viewing));

        $keyUrl = URL::temporarySignedRoute('stream.media.key', $ttl, ['id' => $item->id]);
        $content = preg_replace(
            '/#EXT-X-KEY:METHOD=AES-128,URI="[^"]*"/',
            '#EXT-X-KEY:METHOD=AES-128,URI="' . $keyUrl . '"',
            $content
        );

        // every non-comment line is a reference: a quality playlist (master) or a chunk (media)
        return preg_replace_callback('/^(?!#)(\S+)$/m', function ($m) use ($item, $ttl, $prefix) {
            return URL::temporarySignedRoute('stream.media.asset', $ttl, [
                'id' => $item->id,
                'path' => $prefix . $m[1],
            ]);
        }, $content);
    }

    private function playlistResponse(string $content)
    {
        return response($content, 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function segment(Request $request, $id, $segment)
    {
        $item = $this->publishedItem($id);
        $segment = basename($segment);

        if (!preg_match('/^seg_\d+\.ts$/', $segment)) {
            abort(404);
        }

        $relative = 'hls/' . $item->id . '/' . $segment;
        $disk = Storage::disk('private');

        if (!$disk->exists($relative)) {
            abort(404);
        }

        return $this->streamFile($disk->path($relative), 'video/mp2t');
    }

    public function key(Request $request, $id)
    {
        $item = $this->publishedItem($id);
        $disk = Storage::disk('private');
        $path = $item->encryption_key_path ?: ('hls/' . $item->id . '/enc.key');

        if (!$disk->exists($path)) {
            abort(404);
        }

        return response($disk->get($path), 200, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Unencrypted original (published while media encryption was switched off).
     * BinaryFileResponse answers Range requests, so the browser can seek.
     */
    public function file(Request $request, $id)
    {
        $item = $this->publishedItem($id);
        $disk = Storage::disk('private');
        $path = (string) $item->raw_file_path;

        if ($path === '' || !$disk->exists($path)) {
            abort(404);
        }

        return response()->file($disk->path($path), [
            'Content-Type' => MediaPlayback::mimeFor($path, $item->media_type),
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function publishedItem($id): MediaItem
    {
        return MediaItem::where('id', $id)
            ->where('status', 'published')
            ->where('source_type', 'upload')
            ->firstOrFail();
    }

    private function streamFile(string $absolute, string $mime, bool $cacheable = false): StreamedResponse
    {
        return response()->stream(function () use ($absolute) {
            $handle = fopen($absolute, 'rb');
            if ($handle === false) {
                return;
            }
            fpassthru($handle);
            fclose($handle);
        }, 200, [
            'Content-Type' => $mime,
            'Content-Length' => filesize($absolute),
            // chunks never change once built: let the visitor's browser keep them (private only), so
            // seeking back or replaying does not download them again
            'Cache-Control' => $cacheable ? 'private, max-age=86400, immutable' : 'no-store, no-cache, must-revalidate, private',
            'Accept-Ranges' => 'none',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
