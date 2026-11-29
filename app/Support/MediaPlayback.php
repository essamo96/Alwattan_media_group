<?php

namespace App\Support;

use App\Models\MediaItem;
use App\Models\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Decides how a digital-media item is played, honouring the site setting
 * "تفعيل تشفير فيديوهات الإعلام الرقمي" (settings.media_encryption_enabled):
 *
 *  - encryption ON : uploads play from the AES-128 HLS playlist (existing behaviour).
 *  - encryption OFF: uploads play straight from the original file through a signed,
 *                    range-capable route — no FFmpeg, no HLS.
 *
 * Items encrypted earlier have no original left (the job deletes it), so they keep
 * playing from HLS whatever the setting; items published while encryption was off
 * keep playing from their original until the admin encrypts them.
 */
class MediaPlayback
{
    public static function settings(): ?Settings
    {
        try {
            return Cache::rememberForever('mysettings', fn () => Settings::find(1));
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function encryptionEnabled(): bool
    {
        $settings = self::settings();
        return $settings ? $settings->mediaEncryptionEnabled() : true;
    }

    /**
     * Signed stream for an uploaded item, or null (external item / nothing playable yet).
     *
     * @return array{type:string, playlist?:string, file?:string, mime?:string, expires_at:string}|null
     */
    public static function stream(MediaItem $item): ?array
    {
        if ($item->source_type !== 'upload' || $item->status !== 'published') {
            return null;
        }

        $hasHls = !empty($item->hls_playlist_path);
        $hasFile = $item->hasDirectFile();

        if ($hasHls && (self::encryptionEnabled() || !$hasFile)) {
            $ttl = now()->addSeconds((int) config('digital_media.stream_url_ttl', 300));
            return [
                'type' => 'hls',
                'playlist' => URL::temporarySignedRoute('stream.media.playlist', $ttl, ['id' => $item->id]),
                'expires_at' => $ttl->toIso8601String(),
            ];
        }

        if ($hasFile) {
            // range requests keep coming while the visitor watches/seeks: give the link the
            // length of a viewing session instead of the 5-minute HLS signature
            $ttl = now()->addSeconds((int) config('digital_media.file_url_ttl', 14400));
            return [
                'type' => 'file',
                'file' => URL::temporarySignedRoute('stream.media.file', $ttl, ['id' => $item->id]),
                'mime' => self::mimeFor((string) $item->raw_file_path, $item->media_type),
                'expires_at' => $ttl->toIso8601String(),
            ];
        }

        return null;
    }

    /** youtube | vimeo | soundcloud | hls | null */
    public static function provider(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url)) {
            return 'youtube';
        }
        if (preg_match('~vimeo\.com/(?:video/)?\d+~', $url)) {
            return 'vimeo';
        }
        if (stripos($url, 'soundcloud.com') !== false) {
            return 'soundcloud';
        }
        if (preg_match('~\.m3u8(\?|$)~i', $url)) {
            return 'hls';
        }
        return null;
    }

    /** Embeddable player URL for an external link (unchanged URL when not embeddable). */
    public static function embedUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1] . '?rel=0';
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }
        if (stripos($url, 'soundcloud.com') !== false) {
            return 'https://w.soundcloud.com/player/?url=' . urlencode($url) . '&color=%21213478&auto_play=false';
        }
        return $url;
    }

    public static function mimeFor(string $path, ?string $mediaType = 'video'): string
    {
        $map = [
            'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'mov' => 'video/quicktime',
            'webm' => 'video/webm', 'mkv' => 'video/x-matroska', 'avi' => 'video/x-msvideo',
            'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'aac' => 'audio/aac',
            'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg', 'flac' => 'audio/flac',
        ];
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $map[$ext] ?? ($mediaType === 'audio' ? 'audio/mpeg' : 'video/mp4');
    }
}
