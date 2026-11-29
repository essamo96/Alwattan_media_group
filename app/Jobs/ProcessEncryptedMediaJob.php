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

    public function __construct(public int $mediaItemId)
    {
    }

    public function handle(): void
    {
        $item = MediaItem::find($this->mediaItemId);
        if (!$item || $item->source_type !== 'upload' || empty($item->raw_file_path)) {
            return;
        }

        $item->update(['status' => 'processing', 'processing_error' => null]);

        try {
            $this->encrypt($item);
        } catch (Throwable $e) {
            Log::error('ProcessEncryptedMediaJob failed', [
                'id' => $item->id,
                'error' => $e->getMessage(),
            ]);
            // The raw upload is kept, so the item can be re-processed once the server supports it.
            $item->update([
                'status' => 'failed',
                'processing_error' => mb_substr($e->getMessage(), 0, 2000),
            ]);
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

    private function encrypt(MediaItem $item): void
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

        $hlsDirRelative = 'hls/' . $item->id;
        $hlsDirAbsolute = $disk->path($hlsDirRelative);
        if (!File::isDirectory($hlsDirAbsolute)) {
            File::makeDirectory($hlsDirAbsolute, 0750, true);
        }

        $keyRelative = $hlsDirRelative . '/enc.key';
        $keyAbsolute = $disk->path($keyRelative);
        $keyInfoAbsolute = $disk->path($hlsDirRelative . '/enc.keyinfo');
        $playlistRelative = $hlsDirRelative . '/index.m3u8';
        $playlistAbsolute = $this->ffmpegPath($disk->path($playlistRelative));
        // Forward slashes avoid Windows cmd.exe eating "%05d" via %VAR% expansion
        $segmentPattern = $this->ffmpegPath($hlsDirAbsolute) . '/seg_%05d.ts';
        $rawFfmpeg = $this->ffmpegPath($rawAbsolute);
        $keyAbsoluteFfmpeg = $this->ffmpegPath($keyAbsolute);
        $keyInfoAbsoluteFfmpeg = $this->ffmpegPath($keyInfoAbsolute);

        // Unique random 16-byte AES-128 key per media item
        File::put($keyAbsolute, random_bytes(16));
        @chmod($keyAbsolute, 0640);

        // FFmpeg hls_key_info_file format:
        // line1: URI written into the playlist (served via Laravel)
        // line2: absolute path to the key file on disk
        // line3: optional IV (hex)
        $keyUri = url('/stream/media/' . $item->id . '/key');
        $iv = bin2hex(random_bytes(16));
        File::put($keyInfoAbsolute, $keyUri . "\n" . $keyAbsoluteFfmpeg . "\n" . $iv . "\n");

        $ffmpeg = self::resolveBinary((string) config('digital_media.ffmpeg_bin', 'ffmpeg'), 'ffmpeg');
        $segmentSeconds = (int) config('digital_media.hls_segment_seconds', 8);

        $codecArgs = $item->media_type === 'audio'
            ? ['-c:a', 'aac', '-b:a', '128k', '-vn']
            : ['-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-c:a', 'aac', '-b:a', '128k', '-pix_fmt', 'yuv420p'];

        $command = array_merge(
            [$ffmpeg, '-y', '-i', $rawFfmpeg],
            $codecArgs,
            [
                '-hls_time', (string) $segmentSeconds,
                '-hls_playlist_type', 'vod',
                '-hls_flags', 'independent_segments',
                '-hls_key_info_file', $keyInfoAbsoluteFfmpeg,
                '-hls_segment_filename', $segmentPattern,
                $playlistAbsolute,
            ]
        );

        [$exitCode, $output] = $this->runProcess($command);

        if ($exitCode !== 0 || !is_file($disk->path($playlistRelative))) {
            throw new \RuntimeException('فشل FFmpeg في تشفير الملف: ' . mb_substr($output, -1500));
        }

        // Rewrite playlist key URI to a relative placeholder resolved by StreamMediaController
        $playlist = File::get($disk->path($playlistRelative));
        $playlist = preg_replace(
            '/#EXT-X-KEY:METHOD=AES-128,URI="[^"]*"/',
            '#EXT-X-KEY:METHOD=AES-128,URI="key"',
            $playlist
        );
        File::put($disk->path($playlistRelative), $playlist);

        // Remove keyinfo (contains absolute paths); keep enc.key private
        if (is_file($keyInfoAbsolute)) {
            File::delete($keyInfoAbsolute);
        }

        $item->update([
            'hls_playlist_path' => $playlistRelative,
            'encryption_key_path' => $keyRelative,
            'duration' => $this->probeDuration($rawAbsolute) ?? $item->duration,
            'status' => 'published',
            'processing_error' => null,
        ]);

        // Delete raw original after successful encryption
        if ($disk->exists($rawRelative)) {
            $disk->delete($rawRelative);
        }
        $item->update(['raw_file_path' => null]);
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
    private function runProcess(array $command): array
    {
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
}
