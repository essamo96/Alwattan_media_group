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

class ProcessEncryptedMediaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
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

        $item->update(['status' => 'processing']);

        $disk = Storage::disk('private');
        $rawRelative = $item->raw_file_path;
        $rawAbsolute = $disk->path($rawRelative);

        if (!is_file($rawAbsolute)) {
            $item->update(['status' => 'failed']);
            Log::error('ProcessEncryptedMediaJob: raw file missing', ['id' => $item->id, 'path' => $rawRelative]);
            return;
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
        $rawAbsolute = $this->ffmpegPath($rawAbsolute);
        $keyAbsoluteFfmpeg = $this->ffmpegPath($keyAbsolute);
        $keyInfoAbsoluteFfmpeg = $this->ffmpegPath($keyInfoAbsolute);

        // Unique random 16-byte AES-128 key per media item
        $keyBytes = random_bytes(16);
        File::put($keyAbsolute, $keyBytes);
        @chmod($keyAbsolute, 0640);

        // FFmpeg hls_key_info_file format:
        // line1: URI written into the playlist (served via Laravel)
        // line2: absolute path to the key file on disk
        // line3: optional IV (hex)
        $keyUri = url('/stream/media/' . $item->id . '/key');
        $iv = bin2hex(random_bytes(16));
        File::put($keyInfoAbsolute, $keyUri . "\n" . $keyAbsoluteFfmpeg . "\n" . $iv . "\n");

        $ffmpeg = $this->resolveBinary(
            (string) config('digital_media.ffmpeg_bin', env('FFMPEG_BIN', 'ffmpeg')),
            'ffmpeg'
        );
        $segmentSeconds = (int) config('digital_media.hls_segment_seconds', 8);

        $isAudio = $item->media_type === 'audio';
        $codecArgs = $isAudio
            ? ['-c:a', 'aac', '-b:a', '128k', '-vn']
            : ['-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-c:a', 'aac', '-b:a', '128k', '-pix_fmt', 'yuv420p'];

        $command = array_merge(
            [$ffmpeg, '-y', '-i', $rawAbsolute],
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

        try {
            // proc_open(array) bypasses the shell so Windows does not expand %05d
            [$exitCode, $stderr] = $this->runProcess($command);
            $ok = $exitCode === 0;

            if (!$ok || !is_file($disk->path($playlistRelative))) {
                throw new \RuntimeException('FFmpeg HLS encryption failed: ' . $stderr);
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

            $duration = $this->probeDuration($disk->path($rawRelative));

            $item->update([
                'hls_playlist_path' => $playlistRelative,
                'encryption_key_path' => $keyRelative,
                'duration' => $duration,
                'status' => 'published',
            ]);

            // Delete raw original after successful encryption
            if ($disk->exists($rawRelative)) {
                $disk->delete($rawRelative);
            }
            $item->update(['raw_file_path' => null]);
        } catch (Throwable $e) {
            Log::error('ProcessEncryptedMediaJob failed', [
                'id' => $item->id,
                'error' => $e->getMessage(),
            ]);
            $item->update(['status' => 'failed']);
            throw $e;
        }
    }

    private function probeDuration(string $file): ?int
    {
        try {
            $ffprobe = $this->resolveBinary(
                (string) config('digital_media.ffprobe_bin', env('FFPROBE_BIN', 'ffprobe')),
                'ffprobe'
            );
        } catch (Throwable $e) {
            return null;
        }

        $cmd = sprintf(
            '%s -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 %s 2>&1',
            escapeshellarg($ffprobe),
            escapeshellarg($file)
        );
        $out = trim((string) shell_exec($cmd));
        if ($out === '' || !is_numeric($out)) {
            return null;
        }
        return (int) round((float) $out);
    }

    /**
     * Resolve ffmpeg/ffprobe to an absolute executable path.
     * Supports PATH names and common Laragon Windows installs.
     */
    private function resolveBinary(string $configured, string $name): string
    {
        $configured = trim($configured, " \t\n\r\0\x0B\"'");
        $candidates = array_filter([
            $configured,
            $name,
            'C:/laragon/bin/ffmpeg/' . $name . '.exe',
            'C:/laragon/bin/' . $name . '/' . $name . '.exe',
        ]);

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }

            // Absolute / relative file path
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }

            // On Windows, is_executable() can be unreliable for .exe — accept is_file
            if (is_file($candidate)) {
                return $candidate;
            }

            // Search PATH
            $fromPath = $this->which($candidate);
            if ($fromPath !== null) {
                return $fromPath;
            }
        }

        throw new \RuntimeException(
            "Binary '{$name}' was not found. Set FFMPEG_BIN / FFPROBE_BIN in .env to the full path "
            . '(e.g. C:/laragon/bin/ffmpeg/ffmpeg.exe).'
        );
    }

    private function which(string $binary): ?string
    {
        if (str_contains($binary, '/') || str_contains($binary, '\\')) {
            return null;
        }

        $cmd = PHP_OS_FAMILY === 'Windows'
            ? 'where ' . escapeshellarg($binary) . ' 2>NUL'
            : 'command -v ' . escapeshellarg($binary) . ' 2>/dev/null';

        $out = trim((string) shell_exec($cmd));
        if ($out === '') {
            return null;
        }

        $first = preg_split('/\r\n|\r|\n/', $out)[0] ?? '';
        return ($first !== '' && is_file($first)) ? $first : null;
    }

    /** Normalize paths for FFmpeg (forward slashes work on Windows too). */
    private function ffmpegPath(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    /**
     * Run FFmpeg without shell (keeps %05d intact) and without pipe deadlocks.
     * Progress output is written to a temp log instead of PHP pipes.
     *
     * @param  list<string>  $command
     * @return array{0:int,1:string}
     */
    private function runProcess(array $command): array
    {
        $logFile = storage_path('logs/ffmpeg-' . uniqid('hls_', true) . '.log');
        File::ensureDirectoryExists(dirname($logFile));

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $logFile, 'w'],
            2 => ['file', $logFile, 'a'],
        ];

        $process = @proc_open(
            $command,
            $descriptors,
            $pipes,
            null,
            null,
            ['bypass_shell' => true]
        );

        if (!is_resource($process)) {
            // Fallback: shell with %% escaping for Windows %VAR% expansion
            $shellCommand = array_map(function ($arg) {
                if (PHP_OS_FAMILY === 'Windows') {
                    $arg = str_replace('%', '%%', $arg);
                }
                return escapeshellarg($arg);
            }, $command);
            $cmdLine = implode(' ', $shellCommand) . ' 2>&1';
            $output = [];
            $exitCode = 0;
            exec($cmdLine, $output, $exitCode);
            @unlink($logFile);
            return [$exitCode, implode("\n", $output)];
        }

        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }

        $exitCode = proc_close($process);
        $stderr = is_file($logFile) ? (string) File::get($logFile) : '';
        @unlink($logFile);

        return [$exitCode, trim($stderr)];
    }
}
