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

    public function playlist(Request $request, $id)
    {
        $item = $this->publishedItem($id);
        $disk = Storage::disk('private');
        $path = $item->hls_playlist_path;

        if (!$path || !$disk->exists($path)) {
            abort(404);
        }

        // The playlist link itself stays short-lived (5 min to start watching), but hls.js requests
        // the key and segments progressively while the video plays: they must stay valid for the
        // whole viewing, or a video longer than the TTL stops mid-way with 403 errors.
        $baseTtl = (int) config('digital_media.stream_url_ttl', 300);
        $viewing = (int) $item->duration > 0
            ? (int) $item->duration + $baseTtl * 2
            : (int) config('digital_media.file_url_ttl', 14400);
        $ttl = now()->addSeconds(max($baseTtl, $viewing));
        $content = $disk->get($path);

        // Rewrite relative key + segment names to short-lived signed URLs
        $keyUrl = URL::temporarySignedRoute('stream.media.key', $ttl, ['id' => $item->id]);
        $content = preg_replace(
            '/#EXT-X-KEY:METHOD=AES-128,URI="[^"]*"/',
            '#EXT-X-KEY:METHOD=AES-128,URI="' . $keyUrl . '"',
            $content
        );

        $content = preg_replace_callback('/^(seg_\d+\.ts)$/m', function ($m) use ($item, $ttl) {
            return URL::temporarySignedRoute('stream.media.segment', $ttl, [
                'id' => $item->id,
                'segment' => $m[1],
            ]);
        }, $content);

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

    private function streamFile(string $absolute, string $mime): StreamedResponse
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
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Accept-Ranges' => 'none',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
