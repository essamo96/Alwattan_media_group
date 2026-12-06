<?php

namespace App\Jobs;

use App\Models\MediaItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Encrypts an uploaded media file into AES-128 HLS with FFmpeg.
 *
 * Shared hosting often disables shell_exec / exec / proc_open (disable_functions) and has
 * no FFmpeg. In PHP 8 a disabled function does not exist at all, so calling it is a fatal
 * Error. This job never uses shell_exec, checks process functions before calling them,
 * and turns every failure into status=failed + processing_error instead of throwing
 * (with QUEUE_DRIVER=sync a throw would surface as a 500 in the admin's save request).
 */
class ProcessEncryptedMediaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600;

    /**
     * @param bool $encrypt        AES-128 (encryption on) or plain chunks (encryption off: the original
     *                             keeps playing meanwhile and stays as a fallback).
     * @param bool $keepPublished  rebuilding a video that already plays (re-chunking, "encrypt now"):
     *                             it stays online during the work and a failure never takes it offline.
     */
    public function __construct(public int $mediaItemId, public bool $encrypt = true, public bool $keepPublished = false)
    {
    }

    /**
     * Run FFmpeg outside the admin's web request. nginx in front of PHP returns
     * "504 Gateway Time-out" when the save request stays open for the whole encode.
     * A detached CLI process frees the web worker; if it cannot be started, the job
     * still runs after the response is flushed.
     */
    public static function dispatchBackground(int $mediaItemId, bool $encrypt = true, bool $keepPublished = false): void
    {
        if (!self::spawnCli($mediaItemId, $encrypt, $keepPublished)) {
            self::dispatchAfterResponse($mediaItemId, $encrypt, $keepPublished);
        }
    }

    private static function spawnCli(int $mediaItemId, bool $encrypt, bool $keepPublished): bool
    {
        if (PHP_OS_FAMILY === 'Windows' || !self::functionUsable('proc_open')) {
            return false;
        }

        $php = self::cliPhpBinary();
        $cmd = [escapeshellarg($php), escapeshellarg(base_path('artisan')), 'media:process', (string) (int) $mediaItemId];
        if (!$encrypt) {
            $cmd[] = '--plain';
        }
        if ($keepPublished) {
            $cmd[] = '--keep-published';
        }

        $log = storage_path('logs/media-process.log');
        $script = 'command -v setsid >/dev/null || exit 1; setsid ' . implode(' ', $cmd)
            . ' >> ' . escapeshellarg($log) . ' 2>&1 < /dev/null &';

        $pipes = [];
        $process = @proc_open(['sh', '-c', $script], [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, base_path(), null, ['bypass_shell' => true]);

        if (!is_resource($process)) {
            return false;
        }

        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return proc_close($process) === 0;
    }

    private static function cliPhpBinary(): string
    {
        $candidates = [];
        $binary = (string) PHP_BINARY;
        if ($binary !== '' && !preg_match('/fpm|litespeed|lsphp|cgi/i', $binary)) {
            $candidates[] = $binary;
        }
        $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php';
        $candidates[] = '/usr/bin/php';
        $candidates[] = '/usr/local/bin/php';

        foreach ($candidates as $path) {
            if (is_file($path) && is_executable($path)) {
                return $path;
            }
        }

        return 'php';
    }

    public function handle(): void
    {
        $item = MediaItem::find($this->mediaItemId);
        if (!$item || $item->source_type !== 'upload' || empty($item->raw_file_path)) {
            return;
        }

        // with QUEUE_DRIVER=sync this runs inside the admin's web request: FFmpeg can take minutes
        // for a long video, so the PHP time limit (often 30s) must not cut it off half-way
        @set_time_limit(0);
        @ignore_user_abort(true);

        $softFail = !$this->encrypt || $this->keepPublished;
        $item->update($softFail
            ? ['processing_error' => null]
            : ['status' => 'processing', 'processing_error' => null]);

        try {
            $this->build($item);
        } catch (Throwable $e) {
            Log::error('ProcessEncryptedMediaJob failed', [
                'id' => $item->id,
                'encrypt' => $this->encrypt,
                'error' => $e->getMessage(),
            ]);
            // The raw upload is kept, so the item can be re-processed once the server supports it.
            $message = mb_substr($e->getMessage(), 0, 2000);
            $item->update($softFail
                ? ['processing_error' => 'تعذّر تقسيم الفيديو لمقاطع، وما زال يعمل بالنسخة الحالية: ' . $message]
                : ['status' => 'failed', 'processing_error' => $message]);
        }
    }

    /**
     * Why video processing cannot run in this PHP environment, or null if it can.
     * Used by the admin controller to warn before/after dispatching.
     */
    public static function environmentProblem(): ?string
    {
        if (!self::functionUsable('proc_open') && !self::functionUsable('exec')) {
            return 'السيرفر يمنع تشغيل البرامج الخارجية من PHP (proc_open و exec معطّلتان في disable_functions)، '
                . 'لذلك لا يمكن تشغيل FFmpeg لتشفير الفيديو. فعّل إحداهما من إعدادات PHP في الاستضافة أو استخدم VPS.';
        }

        try {
            self::resolveBinary((string) config('digital_media.ffmpeg_bin', 'ffmpeg'), 'ffmpeg');
        } catch (Throwable $e) {
            return $e->getMessage();
        }

        return null;
    }

    /**
     * Fast-start HLS: keyframes every 2s so every cut lands exactly on the planned chunk length
     * (4s by default — small first download), and (for video) several qualities with a master playlist so the player starts light
     * (360p) and moves up when the connection allows. Output goes to a fresh versioned folder;
     * the item switches to it only when everything succeeded, then older outputs are removed.
     */
    private function build(MediaItem $item): void
    {
        if ($problem = self::environmentProblem()) {
            throw new \RuntimeException($problem);
        }

        $disk = Storage::disk('private');
        $rawRelative = $item->raw_file_path;
        $rawAbsolute = $disk->path($rawRelative);
        if (!is_file($rawAbsolute)) {
            throw new \RuntimeException('الملف الأصلي غير موجود على السيرفر: ' . $rawRelative);
        }

        $baseRelative = 'hls/' . $item->id;
        $buildRelative = $baseRelative . '/r' . date('YmdHis') . bin2hex(random_bytes(2));
        $buildAbsolute = $disk->path($buildRelative);
        File::makeDirectory($buildAbsolute, 0750, true, true);
        $keyInfoAbsolute = $buildAbsolute . '/enc.keyinfo';

        try {
            $ffmpeg = self::resolveBinary((string) config('digital_media.ffmpeg_bin', 'ffmpeg'), 'ffmpeg');
            $streams = $this->probeStreams($rawAbsolute);
            $out = $this->ffmpegPath($buildAbsolute);

            $hlsArgs = [
                '-hls_time', (string) max(2, (int) config('digital_media.hls_segment_seconds', 4)),
                '-hls_playlist_type', 'vod',
                '-hls_flags', 'independent_segments',
            ];

            $keyRelative = null;
            if ($this->encrypt) {
                // Unique random 16-byte AES-128 key per build. keyinfo: playlist URI / key path / IV
                $keyRelative = $buildRelative . '/enc.key';
                File::put($disk->path($keyRelative), random_bytes(16));
                @chmod($disk->path($keyRelative), 0640);
                File::put($keyInfoAbsolute, 'key' . "\n" . $this->ffmpegPath($disk->path($keyRelative)) . "\n" . bin2hex(random_bytes(16)) . "\n");
                array_push($hlsArgs, '-hls_key_info_file', $this->ffmpegPath($keyInfoAbsolute));
            }

            // fallback when the all-in-one command fails: one quality per FFmpeg run (video only)
            $sequential = [];

            if ($item->media_type === 'audio' || !$streams['video']) {
                // audio: one light rendition is enough
                $playlistRelative = $buildRelative . '/index.m3u8';
                $mediaPlaylists = [$playlistRelative];
                $command = array_merge(
                    [$ffmpeg, '-y', '-i', $this->ffmpegPath($rawAbsolute), '-map', '0:a:0', '-vn', '-c:a', 'aac', '-b:a', '128k'],
                    $hlsArgs,
                    ['-hls_segment_filename', $out . '/seg_%05d.ts', $out . '/index.m3u8']
                );
            } else {
                $renditions = self::renditionsFor($streams['width'], $streams['height']);
                $n = count($renditions);
                $x264 = [
                    '-c:v', 'libx264', '-preset', 'veryfast', '-profile:v', 'main', '-pix_fmt', 'yuv420p', '-crf', '23',
                    // a keyframe every 2s and none elsewhere: chunks are cut exactly where planned
                    '-sc_threshold', '0', '-force_key_frames', 'expr:gte(t,n_forced*2)',
                ];
                $filter = '[0:v]split=' . $n . implode('', array_map(fn ($i) => '[s' . $i . ']', range(0, $n - 1)));
                $maps = [];
                $rates = [];
                $streamMap = [];
                foreach ($renditions as $i => $r) {
                    $filter .= ';[s' . $i . ']scale=' . $r['scale'] . '[v' . $i . ']';
                    array_push($maps, '-map', '[v' . $i . ']');
                    if ($streams['audio']) {
                        array_push($maps, '-map', '0:a:0');
                    }
                    // the lightest quality keeps a tight rate buffer: no bursts above what a weak
                    // connection sustains, so it plays without stalling
                    $bufsize = $r['maxrate'] <= 500 ? $r['maxrate'] : $r['maxrate'] * 2;
                    // light qualities are for weak connections: speech stays clear at 48–64k
                    $audioRate = $r['maxrate'] <= 250 ? '48k' : ($r['maxrate'] <= 500 ? '64k' : '96k');
                    array_push($rates, '-maxrate:v:' . $i, $r['maxrate'] . 'k', '-bufsize:v:' . $i, $bufsize . 'k');
                    if ($streams['audio']) {
                        array_push($rates, '-b:a:' . $i, $audioRate);
                    }
                    $streamMap[] = 'v:' . $i . ($streams['audio'] ? ',a:' . $i : '');

                    $sequential[$i] = array_merge(
                        [$ffmpeg, '-y', '-i', $this->ffmpegPath($rawAbsolute), '-map', '0:v:0'],
                        $streams['audio'] ? ['-map', '0:a:0'] : [],
                        ['-vf', 'scale=' . $r['scale']],
                        $x264,
                        ['-maxrate', $r['maxrate'] . 'k', '-bufsize', $bufsize . 'k'],
                        $streams['audio'] ? ['-c:a', 'aac', '-ac', '2', '-b:a', $audioRate] : [],
                        $hlsArgs,
                        [
                            '-master_pl_name', 'master.m3u8',
                            '-hls_segment_filename', $out . '/v' . $i . '/seg_%05d.ts',
                            $out . '/v' . $i . '/index.m3u8',
                        ]
                    );
                }

                $playlistRelative = $buildRelative . '/master.m3u8';
                $mediaPlaylists = array_map(fn ($i) => $buildRelative . '/v' . $i . '/index.m3u8', range(0, $n - 1));
                $command = array_merge(
                    [$ffmpeg, '-y', '-i', $this->ffmpegPath($rawAbsolute), '-filter_complex', $filter],
                    $maps,
                    $x264,
                    $rates,
                    $streams['audio'] ? ['-c:a', 'aac', '-ac', '2'] : [],
                    $hlsArgs,
                    [
                        '-var_stream_map', implode(' ', $streamMap),
                        '-master_pl_name', 'master.m3u8',
                        '-hls_segment_filename', $out . '/v%v/seg_%05d.ts',
                        $out . '/v%v/index.m3u8',
                    ]
                );
            }

            [$exitCode, $output] = $this->runProcess($command);

            if ($exitCode !== 0 || !is_file($disk->path($playlistRelative))) {
                // Shared hosting (CloudLinux/LVE) caps threads, processes and memory per account:
                // several libx264 encoders in one process can fail to start. Retry with the
                // smallest footprint: one quality per run, one thread.
                Log::warning('ProcessEncryptedMediaJob: FFmpeg failed, retrying with the light fallback', [
                    'id' => $item->id,
                    'exit' => $exitCode,
                    'error' => self::ffmpegErrorSummary($output),
                ]);
                if ($sequential) {
                    [$exitCode, $output, $failedCommand] = $this->runSequential($sequential, $buildAbsolute);
                    $command = $failedCommand ?? $command;
                } else {
                    [$exitCode, $output] = $this->runProcess($command, 1);
                }
            }

            if ($exitCode !== 0 || !is_file($disk->path($playlistRelative))) {
                $log = self::keepFailureLog($item->id, $command, $exitCode, $output);
                throw new \RuntimeException(
                    'فشل FFmpeg في تجهيز الفيديو (رمز الخروج ' . $exitCode . '): ' . self::ffmpegErrorSummary($output)
                    . ($log ? ' — السجل الكامل: storage/logs/' . basename($log) : '')
                );
            }

            // the key URI is resolved per request by StreamMediaController (signed, short-lived)
            foreach ($mediaPlaylists as $media) {
                if (!$disk->exists($media)) {
                    throw new \RuntimeException('قائمة المقاطع غير موجودة بعد المعالجة: ' . $media);
                }
                $content = preg_replace('/#EXT-X-KEY:METHOD=AES-128,URI="[^"]*"/', '#EXT-X-KEY:METHOD=AES-128,URI="key"', $disk->get($media));
                $disk->put($media, $content);
            }
        } catch (Throwable $e) {
            // nothing half-built is left behind; the previous version (if any) is untouched
            File::deleteDirectory($buildAbsolute);
            throw $e;
        } finally {
            if (is_file($keyInfoAbsolute)) {
                File::delete($keyInfoAbsolute); // contains absolute paths
            }
        }

        $item->update([
            'hls_playlist_path' => $playlistRelative,
            'encryption_key_path' => $keyRelative,
            'duration' => $this->probeDuration($rawAbsolute) ?? $item->duration,
            'status' => 'published',
            'processing_error' => null,
        ]);

        // older outputs of this item (previous builds / legacy single playlist) are no longer used
        foreach (File::files($disk->path($baseRelative)) as $file) {
            File::delete($file->getPathname());
        }
        foreach (File::directories($disk->path($baseRelative)) as $dir) {
            if (str_replace('\\', '/', $dir) !== str_replace('\\', '/', $buildAbsolute)) {
                File::deleteDirectory($dir);
            }
        }

        if ($this->encrypt) {
            // the encrypted chunks replace the original
            if ($disk->exists($rawRelative)) {
                $disk->delete($rawRelative);
            }
            $item->update(['raw_file_path' => null]);
        }
    }

    /**
     * Qualities to produce, by the video's short side (works for landscape and portrait), never
     * upscaling. Configured in config/digital_media.php → hls_renditions (short side => max kbps).
     *
     * @return list<array{scale:string, maxrate:int}>
     */
    public static function renditionsFor(?int $width, ?int $height): array
    {
        $width = (int) $width;
        $height = (int) $height;
        $portrait = $height > $width;
        $short = min($width ?: $height, $height ?: $width);

        $configured = (array) config('digital_media.hls_renditions', [144 => 200, 240 => 400, 360 => 900, 720 => 2800]);
        ksort($configured);

        $out = [];
        $next = null;
        foreach ($configured as $side => $maxrate) {
            if ($short && $side > $short) {
                $next = $next ?? ['side' => (int) $side, 'maxrate' => (int) $maxrate];
                continue;
            }
            $out[] = ['side' => (int) $side, 'maxrate' => (int) $maxrate];
        }

        // A source between two qualities (e.g. 576p) also gets a quality at its own size, so it
        // never loses resolution; bitrate scaled by area from the next quality up.
        $top = $out ? end($out)['side'] : 0;
        if ($short && $next && $short - $top > 16) {
            $side = $short - ($short % 2);
            $maxrate = (int) round($next['maxrate'] * ($side / $next['side']) ** 2);
            $out[] = ['side' => $side, 'maxrate' => max($maxrate, $out ? end($out)['maxrate'] : 0)];
        }
        if (!$out) {
            // size unknown (no ffprobe): the configured qualities as they are
            foreach ($configured as $side => $maxrate) {
                $out[] = ['side' => (int) $side, 'maxrate' => (int) $maxrate];
            }
        }

        return array_map(fn ($r) => [
            'scale' => $portrait ? $r['side'] . ':-2' : '-2:' . $r['side'],
            'maxrate' => $r['maxrate'],
        ], $out);
    }

    /** @return array{video:bool, audio:bool, width:?int, height:?int} */
    private function probeStreams(string $file): array
    {
        $info = ['video' => false, 'audio' => false, 'width' => null, 'height' => null];
        try {
            $ffprobe = self::resolveBinary((string) config('digital_media.ffprobe_bin', 'ffprobe'), 'ffprobe');
            [$exitCode, $out] = $this->runProcess([
                $ffprobe, '-v', 'error', '-show_entries', 'stream=codec_type,width,height', '-of', 'json', $this->ffmpegPath($file),
            ]);
        } catch (Throwable $e) {
            // without ffprobe: assume a normal video with sound
            return ['video' => true, 'audio' => true, 'width' => null, 'height' => null];
        }
        $json = json_decode(substr($out, (int) strpos($out, '{')), true);
        foreach (($json['streams'] ?? []) as $st) {
            if (($st['codec_type'] ?? '') === 'video' && !$info['video']) {
                $info['video'] = true;
                $info['width'] = isset($st['width']) ? (int) $st['width'] : null;
                $info['height'] = isset($st['height']) ? (int) $st['height'] : null;
            }
            if (($st['codec_type'] ?? '') === 'audio') {
                $info['audio'] = true;
            }
        }
        if ($exitCode !== 0 || (!$info['video'] && !$info['audio'])) {
            return ['video' => true, 'audio' => true, 'width' => null, 'height' => null];
        }
        return $info;
    }

    /**
     * Rebuild an original file from an item's current HLS output (its best quality), for items
     * whose upload was deleted after encryption. Lossless: chunks are decrypted and joined
     * (-c copy), nothing is re-encoded. Returns the new file's path on the private disk.
     */
    public static function rebuildSourceFromHls(MediaItem $item): string
    {
        $disk = Storage::disk('private');
        $entry = (string) $item->hls_playlist_path;
        if ($entry === '' || !$disk->exists($entry)) {
            throw new \RuntimeException('لا توجد مقاطع HLS لهذا الوسيط: #' . $item->id);
        }

        $media = $entry;
        $content = $disk->get($entry);
        if (str_contains($content, '#EXT-X-STREAM-INF')) {
            // master playlist: take the highest quality
            preg_match_all('/#EXT-X-STREAM-INF:[^\n]*BANDWIDTH=(\d+)[^\n]*\r?\n(\S+)/', $content, $m, PREG_SET_ORDER);
            usort($m, fn ($a, $b) => (int) $b[1] <=> (int) $a[1]);
            if (!$m) {
                throw new \RuntimeException('قائمة التشغيل الرئيسية لا تحتوي جودات: ' . $entry);
            }
            $media = dirname($entry) . '/' . $m[0][2];
        }

        $job = new self(0);
        $mediaDir = dirname($media);
        $text = $disk->get($media);
        $keyRelative = $item->encryption_key_path ?: dirname($entry) . '/enc.key';
        // local copy of the playlist pointing at the key and chunks on disk
        $text = preg_replace(
            '/(#EXT-X-KEY:[^\n]*URI=")[^"]*(")/',
            '${1}file:' . $job->ffmpegPath($disk->path($keyRelative)) . '${2}',
            $text
        );
        $text = preg_replace_callback('/^(?!#)(\S+)$/m', fn ($s) => 'file:' . $job->ffmpegPath($disk->path($mediaDir . '/' . $s[1])), $text);

        $stamp = date('YmdHis');
        $tmpRelative = 'raw_media/rebuild_' . $item->id . '_' . $stamp . '.m3u8';
        $outRelative = 'raw_media/rebuild_' . $item->id . '_' . $stamp . ($item->media_type === 'audio' ? '.m4a' : '.mp4');
        $disk->put($tmpRelative, $text);

        try {
            $ffmpeg = self::resolveBinary((string) config('digital_media.ffmpeg_bin', 'ffmpeg'), 'ffmpeg');
            [$exitCode, $output] = $job->runProcess([
                $ffmpeg, '-y', '-allowed_extensions', 'ALL', '-protocol_whitelist', 'file,crypto,data',
                '-i', $job->ffmpegPath($disk->path($tmpRelative)),
                '-c', 'copy', '-bsf:a', 'aac_adtstoasc', '-movflags', '+faststart',
                $job->ffmpegPath($disk->path($outRelative)),
            ]);
        } finally {
            $disk->delete($tmpRelative);
        }

        if ($exitCode !== 0 || !$disk->exists($outRelative) || $disk->size($outRelative) < 1024) {
            $disk->delete($outRelative);
            throw new \RuntimeException('تعذّر استخراج الفيديو من المقاطع الحالية: ' . mb_substr($output, -800));
        }

        return $outRelative;
    }

    /**
     * Duration (seconds) of a file on the private disk, or null when ffprobe can't run here.
     * Used for uploads published directly while media encryption is switched off.
     */
    public static function probeStoredDuration(string $relativePath): ?int
    {
        if (!self::functionUsable('proc_open') && !self::functionUsable('exec')) {
            return null;
        }
        $absolute = Storage::disk('private')->path($relativePath);
        if (!is_file($absolute)) {
            return null;
        }
        try {
            return (new self(0))->probeDuration($absolute);
        } catch (Throwable $e) {
            return null;
        }
    }

    private function probeDuration(string $file): ?int
    {
        try {
            $ffprobe = self::resolveBinary((string) config('digital_media.ffprobe_bin', 'ffprobe'), 'ffprobe');
            [$exitCode, $out] = $this->runProcess([
                $ffprobe, '-v', 'error', '-show_entries', 'format=duration',
                '-of', 'default=noprint_wrappers=1:nokey=1', $this->ffmpegPath($file),
            ]);
        } catch (Throwable $e) {
            return null;
        }

        $out = trim(preg_split('/\r\n|\r|\n/', $out)[0] ?? '');
        if ($exitCode !== 0 || $out === '' || !is_numeric($out)) {
            return null;
        }
        return (int) round((float) $out);
    }

    /**
     * Grab one JPEG frame from a private raw video when the admin did not upload a cover.
     * Returns a public-relative path, or null if FFmpeg cannot read the file.
     */
    public static function posterFromRaw(?string $relative, float $atSeconds = 1.0): ?string
    {
        if ($relative === null || trim($relative) === '' || self::environmentProblem()) {
            return null;
        }

        $source = Storage::disk('private')->path($relative);
        if (!is_file($source)) {
            return null;
        }

        try {
            $folder = \App\Support\MediaUpload::ensureAbsoluteDirectory(public_path('uploads/digital_media'));
        } catch (\RuntimeException $e) {
            return null;
        }

        $name = 'poster_' . time() . '_' . bin2hex(random_bytes(3)) . '.jpg';
        $dest = $folder . DIRECTORY_SEPARATOR . $name;

        try {
            $ffmpeg = self::resolveBinary((string) config('digital_media.ffmpeg_bin', 'ffmpeg'), 'ffmpeg');
        } catch (Throwable $e) {
            return null;
        }

        $command = [
            $ffmpeg, '-y',
            '-ss', (string) max(0, $atSeconds),
            '-i', str_replace('\\', '/', $source),
            '-frames:v', '1',
            '-q:v', '3',
            str_replace('\\', '/', $dest),
        ];

        [$code] = (new self(0))->runProcess($command);
        if ($code !== 0 || !is_file($dest) || filesize($dest) < 100) {
            if (is_file($dest)) {
                @unlink($dest);
            }
            return null;
        }

        return 'uploads/digital_media/' . $name;
    }

    /**
     * Encodes each quality in its own single-threaded FFmpeg run, then joins their master
     * playlists into one master.m3u8 (same layout as the all-in-one command: v0/, v1/, …).
     *
     * @param  array<int, list<string>>  $commands  rendition index => command
     * @return array{0:int, 1:string, 2:?list<string>}  exit code, output, the failed command (null on success)
     */
    private function runSequential(array $commands, string $buildAbsolute): array
    {
        // leftovers of the failed all-in-one attempt (the key / keyinfo files stay)
        File::delete($buildAbsolute . '/master.m3u8');
        foreach (File::directories($buildAbsolute) as $dir) {
            File::deleteDirectory($dir);
        }

        $version = '#EXT-X-VERSION:3';
        $variants = [];
        foreach ($commands as $i => $cmd) {
            $dir = $buildAbsolute . '/v' . $i;
            File::makeDirectory($dir, 0750, true, true);

            [$code, $output] = $this->runProcess($cmd, 1);
            $master = $dir . '/master.m3u8';
            if ($code !== 0 || !is_file($dir . '/index.m3u8') || !is_file($master)) {
                return [$code ?: 1, $output, $cmd];
            }

            $lines = preg_split('/\r?\n/', (string) File::get($master)) ?: [];
            File::delete($master);
            foreach ($lines as $line) {
                if (str_starts_with($line, '#EXT-X-VERSION:')) {
                    $version = $line;
                }
                if (str_starts_with($line, '#EXT-X-STREAM-INF:')) {
                    $variants[] = $line . "\n" . 'v' . $i . '/index.m3u8';
                }
            }
        }

        if (!$variants) {
            return [1, 'FFmpeg لم يكتب أي جودة في قوائم التشغيل.', null];
        }

        File::put($buildAbsolute . '/master.m3u8', "#EXTM3U\n" . $version . "\n" . implode("\n\n", $variants) . "\n");

        return [0, '', null];
    }

    /**
     * The lines that explain an FFmpeg failure. Its output starts with the banner, build
     * configuration and the input's metadata; the reason is a few lines near the end, so a plain
     * head/tail cut shows the admin metadata instead of the error.
     */
    public static function ffmpegErrorSummary(string $output): string
    {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/[\r\n]+/', $output) ?: []),
            fn ($l) => $l !== ''
        ));

        $hits = array_values(array_unique(array_filter($lines, fn ($l) =>
            preg_match('/error|invalid|unable|fail|cannot|could not|not found|unknown|unrecognized|no such|denied|killed|memory|resource temporarily|not supported|incorrect|too many|abort|exceed/i', $l)
            && !preg_match('/^(configuration:|built with|lib[a-z]+\s+\d)/i', $l)
        )));

        $picked = $hits ? array_slice($hits, -6) : array_slice($lines, -5);
        if (!$picked) {
            return 'لم يُرجع FFmpeg أي رسالة (قد تكون الاستضافة أوقفت العملية).';
        }

        $text = implode(' | ', $picked);
        return mb_strlen($text) > 700 ? '…' . mb_substr($text, -700) : $text;
    }

    /** Full FFmpeg output of a failed build, kept for diagnosis (one file per item, latest only). */
    private static function keepFailureLog(int $id, array $command, int $exitCode, string $output): ?string
    {
        try {
            foreach (glob(storage_path('logs/ffmpeg-failed-' . $id . '-*.log')) ?: [] as $old) {
                @unlink($old);
            }
            $path = storage_path('logs/ffmpeg-failed-' . $id . '-' . date('Ymd-His') . '.log');
            File::put($path, 'exit code: ' . $exitCode . "\ncommand: " . implode(' ', $command) . "\n\n" . $output . "\n");
            return $path;
        } catch (Throwable $e) {
            return null;
        }
    }

    /** True only if the function exists and is not listed in disable_functions. */
    public static function functionUsable(string $function): bool
    {
        if (!function_exists($function)) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return !in_array($function, $disabled, true);
    }

    /**
     * Resolve ffmpeg/ffprobe to an absolute executable path without any shell call:
     * the configured value (FFMPEG_BIN / FFPROBE_BIN), then every PATH directory and
     * common install locations (incl. ~/bin and <project>/bin for a static build).
     */
    public static function resolveBinary(string $configured, string $name): string
    {
        $configured = trim($configured, " \t\n\r\0\x0B\"'");
        $isWindows = PHP_OS_FAMILY === 'Windows';

        if ($configured !== '' && (str_contains($configured, '/') || str_contains($configured, '\\'))) {
            if (self::isRunnable($configured)) {
                return $configured;
            }
        }

        $names = array_values(array_unique(array_filter([basename($configured), $name])));
        $dirs = array_filter(explode(PATH_SEPARATOR, (string) getenv('PATH')));
        $home = getenv('HOME') ?: (getenv('USERPROFILE') ?: '');
        $dirs = array_merge($dirs, [
            '/usr/local/bin', '/usr/bin', '/bin', '/opt/bin', '/snap/bin',
            $home !== '' ? $home . '/bin' : null,
            storage_path('app/bin'),
            base_path('bin'),
            'C:/laragon/bin/ffmpeg',
            'C:/laragon/bin/' . $name,
        ]);

        foreach (array_unique(array_filter($dirs)) as $dir) {
            foreach ($names as $binary) {
                foreach ($isWindows ? ['', '.exe'] : [''] as $ext) {
                    $candidate = rtrim($dir, '/\\') . '/' . $binary . $ext;
                    if (self::isRunnable($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        throw new \RuntimeException(
            "برنامج {$name} غير موجود أو لا يمكن الوصول إليه. " . self::describePath($configured)
            . ' ضع نسخة static منه في storage/app/bin داخل المشروع، أو ضع مساره الكامل في .env (FFMPEG_BIN / FFPROBE_BIN).'
        );
    }

    /** Explains why a configured binary path was rejected (shown to the admin). */
    private static function describePath(string $path): string
    {
        if ($path === '' || !(str_contains($path, '/') || str_contains($path, '\\'))) {
            return "لم يُحدَّد مسار كامل (القيمة الحالية: '{$path}').";
        }

        $basedir = (string) ini_get('open_basedir');
        if ($basedir !== '') {
            $allowed = false;
            foreach (explode(PATH_SEPARATOR, $basedir) as $dir) {
                if ($dir !== '' && str_starts_with($path, rtrim($dir, '/'))) {
                    $allowed = true;
                    break;
                }
            }
            if (!$allowed) {
                return "المسار {$path} خارج المجلدات المسموحة لـ PHP على هذا السيرفر (open_basedir: {$basedir}).";
            }
        }

        if (!@file_exists($path)) {
            return "المسار {$path} غير موجود.";
        }

        return "المسار {$path} موجود لكنه غير قابل للتنفيذ (نفّذ chmod +x عليه).";
    }

    private static function isRunnable(string $path): bool
    {
        // @: open_basedir restrictions on shared hosting emit warnings for paths outside it
        if (!@is_file($path)) {
            return false;
        }
        // On Windows, is_executable() is unreliable for .exe — accept is_file
        return PHP_OS_FAMILY === 'Windows' || @is_executable($path);
    }

    /** Normalize paths for FFmpeg (forward slashes work on Windows too). */
    private function ffmpegPath(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    /**
     * Run a binary and return [exitCode, combined output].
     * Prefers proc_open without a shell (keeps %05d intact, no pipe deadlocks: output goes
     * to a temp file); falls back to exec only if proc_open is disabled.
     *
     * @param  list<string>  $command
     * @return array{0:int,1:string}
     */
    protected function runProcess(array $command, ?int $threads = null): array
    {
        $command = self::politeCommand($command, $threads);

        if (self::functionUsable('proc_open')) {
            $logFile = storage_path('logs/ffmpeg-' . uniqid('hls_', true) . '.log');
            File::ensureDirectoryExists(dirname($logFile));

            $process = proc_open(
                $command,
                [0 => ['pipe', 'r'], 1 => ['file', $logFile, 'w'], 2 => ['file', $logFile, 'a']],
                $pipes,
                null,
                null,
                ['bypass_shell' => true]
            );

            if (is_resource($process)) {
                if (isset($pipes[0]) && is_resource($pipes[0])) {
                    fclose($pipes[0]);
                }
                $exitCode = proc_close($process);
                $output = is_file($logFile) ? (string) File::get($logFile) : '';
                @unlink($logFile);
                return [$exitCode, trim($output)];
            }
            @unlink($logFile);
        }

        if (self::functionUsable('exec')) {
            $cmdLine = implode(' ', array_map(function ($arg) {
                // Windows: escape %VAR% expansion
                return escapeshellarg(PHP_OS_FAMILY === 'Windows' ? str_replace('%', '%%', $arg) : $arg);
            }, $command)) . ' 2>&1';
            $output = [];
            $exitCode = 1;
            exec($cmdLine, $output, $exitCode);
            return [$exitCode, implode("\n", $output)];
        }

        throw new \RuntimeException('تعذّر تشغيل FFmpeg: proc_open و exec معطّلتان على هذا السيرفر.');
    }

    /**
     * Keep a conversion from taking the whole server: FFmpeg gets a thread cap
     * (digital_media.ffmpeg_threads) and, on Linux, the lowest CPU priority, so uploads and
     * page requests running at the same time stay responsive.
     *
     * @param  list<string>  $command
     * @return list<string>
     */
    private static function politeCommand(array $command, ?int $threads = null): array
    {
        if (!$command || !str_contains(strtolower(basename((string) $command[0])), 'ffmpeg')) {
            return $command;
        }

        $threads = $threads ?? (int) config('digital_media.ffmpeg_threads', 2);
        if ($threads > 0 && count($command) > 2) {
            $t = (string) $threads;
            $binary = array_shift($command);
            $output = array_pop($command);
            // global (filters) + input (decoding) + output (encoding: applies to every encoder)
            $command = array_merge([$binary, '-filter_threads', $t, '-threads', $t], $command, ['-threads', $t, $output]);
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            foreach (['/usr/bin/nice', '/bin/nice'] as $nice) {
                if (@is_file($nice) && @is_executable($nice)) {
                    array_unshift($command, $nice, '-n', '15');
                    break;
                }
            }
        }

        return $command;
    }
}
