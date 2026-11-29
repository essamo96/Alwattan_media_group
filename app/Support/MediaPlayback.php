<?php

namespace App\Support;

use App\Models\MediaItem;
use App\Models\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Decides how a digital-media item is played, honouring the site setting
 * "تفعيل تشفير فيديوهات الإعلام الرقمي" (settings.media_encryption_enabled):
 *
 *  - encryption ON : uploads play from AES-128 HLS chunks (adaptive qualities).
 *  - encryption OFF: uploads play from plain (unencrypted) HLS chunks when FFmpeg could build
 *                    them, otherwise straight from the original file through a signed,
 *                    range-capable route.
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
        $hlsEncrypted = $hasHls && !empty($item->encryption_key_path);
        $hasFile = $item->hasDirectFile();

        // Chunks (HLS) start much faster than a whole file, so they win whenever they exist —
        // except an *encrypted* rendition while encryption is switched off and the original
        // file is still there (then the original plays, unencrypted, as the setting asks).
        if ($hasHls && (self::encryptionEnabled() || !$hlsEncrypted || !$hasFile)) {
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

    /** Hosts whose short/share links only reveal the real video address after a redirect. */
    private const RESOLVABLE_HOSTS = ['fb.watch', 'facebook.com', 'fb.com', 'vm.tiktok.com', 'vt.tiktok.com', 'tiktok.com', 'dai.ly'];

    /**
     * How an external link is shown *inside* the site's own player frame (modal / hero slide)
     * instead of sending the visitor away:
     *
     *  - kind        : embed (iframe of the platform's player) | hls | file | link (nothing embeddable)
     *  - provider    : youtube | vimeo | facebook | instagram | tiktok | dailymotion | twitter
     *                  | gdrive | soundcloud | hls | file | null
     *  - orientation : landscape | portrait (reels, shorts, TikTok… are vertical: the frame adapts)
     *  - controllable: the embed reports play/pause/ended and obeys play/pause/mute (YouTube, Vimeo)
     *  - unresolved  : (only when true) a share link whose real video address could not be found
     *
     * @return array{kind:string, provider:?string, url:?string, orientation:string, controllable:bool, mime:?string}
     */
    public static function external(?string $url): array
    {
        $out = ['kind' => 'link', 'provider' => null, 'url' => $url, 'orientation' => 'landscape', 'controllable' => false, 'mime' => null];
        $url = trim((string) $url);
        if ($url === '' || !preg_match('~^https?://~i', $url)) {
            return array_merge($out, ['kind' => 'none', 'url' => null]);
        }

        // share / short links (facebook.com/share/v/…, fb.watch/…, vm.tiktok.com/…) → real address
        $url = self::resolveShareLink($url);
        $host = self::host($url);
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        // ---------------------------------------------------------------- YouTube
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
            $start = self::startSeconds($query['t'] ?? $query['start'] ?? null);
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'youtube', 'controllable' => true,
                'url' => 'https://www.youtube.com/embed/' . $m[1] . '?rel=0' . ($start ? '&start=' . $start : ''),
                'orientation' => str_contains($url, '/shorts/') ? 'portrait' : 'landscape',
            ]);
        }

        // ---------------------------------------------------------------- Vimeo
        if (preg_match('~vimeo\.com/(?:.*?/)?(?:video/)?(\d{5,})(?:/([0-9a-f]{6,}))?~i', $url, $m)) {
            $hash = $m[2] ?? ($query['h'] ?? null);
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'vimeo', 'controllable' => true,
                'url' => 'https://player.vimeo.com/video/' . $m[1] . ($hash ? '?h=' . rawurlencode($hash) : ''),
            ]);
        }

        // ---------------------------------------------------------------- Facebook (videos, reels, watch)
        if (self::hostIs($host, ['facebook.com', 'fb.com', 'fb.watch'])) {
            $href = null;
            $portrait = false;
            if (preg_match('~/reels?/(\d+)~', $path, $m)) {
                $href = 'https://www.facebook.com/reel/' . $m[1];
                $portrait = true;
            } elseif (!empty($query['v']) && ctype_digit((string) $query['v'])) {
                $href = 'https://www.facebook.com/watch/?v=' . $query['v'];
            } elseif (preg_match('~^/([^/]+)/videos/(?:[^/]+/)?(\d+)~', $path, $m)) {
                $href = 'https://www.facebook.com/' . $m[1] . '/videos/' . $m[2] . '/';
            } elseif (preg_match('~^/(?:video|videos)/(\d+)~', $path, $m) || preg_match('~/videos/(\d+)~', $path, $m)) {
                $href = 'https://www.facebook.com/watch/?v=' . $m[1];
            } elseif (preg_match('~^/share/(?:v|r)/[^/]+~', $path) || $host === 'fb.watch') {
                // a share link Facebook would not resolve for us: its player cannot show it either,
                // so it stays a link (the admin is told to paste the video's own address instead)
                return array_merge($out, ['provider' => 'facebook', 'unresolved' => true]);
            }
            if ($href) {
                return array_merge($out, [
                    'kind' => 'embed', 'provider' => 'facebook',
                    'url' => 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($href) . '&show_text=false&autoplay=true&allowfullscreen=true',
                    'orientation' => $portrait ? 'portrait' : 'landscape',
                ]);
            }
        }

        // ---------------------------------------------------------------- Instagram (reels / posts / IGTV)
        if (self::hostIs($host, ['instagram.com', 'instagr.am']) && preg_match('~/(reels?|p|tv)/([A-Za-z0-9_-]+)~', $path, $m)) {
            $kind = $m[1] === 'p' ? 'p' : 'reel';
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'instagram',
                'url' => 'https://www.instagram.com/' . $kind . '/' . $m[2] . '/embed/',
                'orientation' => 'portrait',
            ]);
        }

        // ---------------------------------------------------------------- TikTok
        if (self::hostIs($host, ['tiktok.com']) && preg_match('~/(?:video|embed(?:/v2)?|player/v1)/(\d{8,})~', $path, $m)) {
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'tiktok',
                'url' => 'https://www.tiktok.com/player/v1/' . $m[1] . '?autoplay=1&rel=0&description=0&music_info=0',
                'orientation' => 'portrait',
            ]);
        }

        // ---------------------------------------------------------------- Dailymotion
        if ((self::hostIs($host, ['dailymotion.com']) && preg_match('~/(?:embed/)?video/([A-Za-z0-9]+)~', $path, $m))
            || ($host === 'dai.ly' && preg_match('~^/([A-Za-z0-9]+)~', $path, $m))) {
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'dailymotion',
                'url' => 'https://www.dailymotion.com/embed/video/' . $m[1] . '?autoplay=1',
            ]);
        }

        // ---------------------------------------------------------------- X / Twitter (video posts)
        if (self::hostIs($host, ['twitter.com', 'x.com']) && preg_match('~/status(?:es)?/(\d+)~', $path, $m)) {
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'twitter',
                'url' => 'https://platform.twitter.com/embed/Tweet.html?id=' . $m[1] . '&theme=dark&dnt=true&hideThread=true',
                'orientation' => 'portrait',
            ]);
        }

        // ---------------------------------------------------------------- Google Drive
        if (self::hostIs($host, ['drive.google.com']) && (preg_match('~/file/d/([A-Za-z0-9_-]+)~', $path, $m) || (!empty($query['id']) && preg_match('~^([A-Za-z0-9_-]+)$~', (string) $query['id'], $m)))) {
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'gdrive',
                'url' => 'https://drive.google.com/file/d/' . $m[1] . '/preview',
            ]);
        }

        // ---------------------------------------------------------------- SoundCloud
        if (self::hostIs($host, ['soundcloud.com'])) {
            return array_merge($out, [
                'kind' => 'embed', 'provider' => 'soundcloud',
                'url' => 'https://w.soundcloud.com/player/?url=' . urlencode($url) . '&color=%23213478&auto_play=true&visual=true',
            ]);
        }

        // ---------------------------------------------------------------- direct streams / files
        if (preg_match('~\.m3u8(\?|$)~i', $path . '?')) {
            return array_merge($out, ['kind' => 'hls', 'provider' => 'hls', 'url' => $url, 'mime' => 'application/vnd.apple.mpegurl']);
        }
        if (preg_match('~\.(mp4|webm|m4v|mov|ogv|mp3|m4a|aac|wav|ogg|oga|flac)$~i', $path, $m)) {
            $audio = in_array(strtolower($m[1]), ['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'flac'], true);
            return array_merge($out, [
                'kind' => 'file', 'provider' => 'file', 'url' => $url,
                'mime' => self::mimeFor($path, $audio ? 'audio' : 'video'),
            ]);
        }

        return $out;
    }

    /** youtube | vimeo | facebook | instagram | tiktok | … | hls | file | null */
    public static function provider(?string $url): ?string
    {
        return self::external($url)['provider'];
    }

    /** Embeddable player URL for an external link (unchanged URL when not embeddable). */
    public static function embedUrl(?string $url): ?string
    {
        $ext = self::external($url);
        return $ext['kind'] === 'embed' ? $ext['url'] : $url;
    }

    private static function host(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return preg_replace('~^(?:www\.|m\.|mobile\.|web\.|mbasic\.)~', '', $host);
    }

    private static function hostIs(string $host, array $domains): bool
    {
        foreach ($domains as $d) {
            if ($host === $d || str_ends_with($host, '.' . $d)) {
                return true;
            }
        }
        return false;
    }

    private static function startSeconds($t): int
    {
        if ($t === null || $t === '') {
            return 0;
        }
        if (ctype_digit((string) $t)) {
            return (int) $t;
        }
        if (preg_match('~^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$~', (string) $t, $m)) {
            return ((int) ($m[1] ?? 0)) * 3600 + ((int) ($m[2] ?? 0)) * 60 + (int) ($m[3] ?? 0);
        }
        return 0;
    }

    /**
     * facebook.com/share/v/…, fb.watch/…, vm.tiktok.com/…, dai.ly/… hide the real video id
     * behind a redirect: follow it once (only for these known hosts) and remember the answer.
     */
    private static function resolveShareLink(string $url): string
    {
        $host = self::host($url);
        if (!self::hostIs($host, self::RESOLVABLE_HOSTS)) {
            return $url;
        }
        $path = (string) parse_url($url, PHP_URL_PATH);
        $isShare = $host === 'fb.watch' || $host === 'vm.tiktok.com' || $host === 'vt.tiktok.com'
            || preg_match('~^/share/(?:v|r)/~', $path)
            || ($host === 'tiktok.com' && preg_match('~^/t/~', $path));
        if (!$isShare) {
            return $url;
        }

        try {
            $key = 'media_ext_resolve:' . sha1($url);
            $cached = Cache::get($key);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
            $resolved = (function () use ($url) {
                $final = $url;
                try {
                    $response = Http::withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
                        'Accept-Language' => 'en-US,en;q=0.8',
                    ])->withOptions([
                        'allow_redirects' => ['max' => 6, 'track_redirects' => true],
                    ])->connectTimeout(3)->timeout(4)->get($url);

                    $chain = $response->header('X-Guzzle-Redirect-History');
                    $hops = array_filter(array_map('trim', explode(',', (string) $chain)));
                    foreach (array_reverse($hops) as $hop) {
                        // a login wall keeps the real address in ?next=
                        parse_str((string) parse_url($hop, PHP_URL_QUERY), $q);
                        if (!empty($q['next']) && preg_match('~^https?://~', $q['next'])) {
                            $hop = $q['next'];
                        }
                        if (preg_match('~/(?:reels?|videos?|watch|video)/|[?&]v=\d~', $hop)) {
                            $final = $hop;
                            break;
                        }
                    }
                    if ($final === $url && preg_match('~<meta[^>]+property="og:url"[^>]+content="([^"]+)"~i', (string) $response->body(), $m)) {
                        $og = html_entity_decode($m[1]);
                        if (preg_match('~/(?:reels?|videos?|watch|video)/|[?&]v=\d~', $og)) {
                            $final = $og;
                        }
                    }
                } catch (Throwable $e) {
                    // offline / blocked: keep the share link (Facebook's player accepts it as is)
                }
                return $final;
            })();
            // a real answer is kept for a month; a failed attempt is retried a few hours later
            Cache::put($key, $resolved, $resolved === $url ? now()->addHours(6) : now()->addDays(30));
            return $resolved;
        } catch (Throwable $e) {
            return $url;
        }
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
