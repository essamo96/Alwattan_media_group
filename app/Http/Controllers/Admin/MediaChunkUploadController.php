<?php

namespace App\Http\Controllers\Admin;

use App\Support\ResumableUpload;
use Illuminate\Http\Request;

class MediaChunkUploadController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'digital_media_items';
    }

    protected function loadsAdminChrome(): bool
    {
        return false;
    }

    /**
     * Receive resumable chunks into storage/app/private/raw_media.
     */
    public function status(Request $request)
    {
        $this->releaseSession($request);
        [$status, $body] = ResumableUpload::resume($request);

        return response()->json($body, $status);
    }

    public function upload(Request $request)
    {
        // A chunk (and especially merging a large file on the last chunk) can take longer
        // than a page load. PHP locks the session for the whole request, so opening the
        // add page in the same browser waits until nginx returns 504. Auth is already done.
        $this->releaseSession($request);
        if ((int) $request->input('resumableChunkNumber', 0) === 1) {
            ResumableUpload::scheduleStaleSweep();
        }

        // Parallel chunks create the same folder at once. On the losing request PHP warns
        // "mkdir(): File exists" and Laravel turns that warning into an exception, which
        // aborts a chunk that can still be stored because the folder is already there.
        $previous = set_error_handler(function (int $severity, string $message, string $file = '', int $line = 0) use (&$previous) {
            if (($severity & E_WARNING) && str_contains($message, 'mkdir') && str_contains($message, 'File exists')) {
                return true;
            }
            if (is_callable($previous)) {
                return $previous($severity, $message, $file, $line);
            }

            return false;
        });

        try {
            [$status, $body] = ResumableUpload::accept($request);
            return response()->json($body, $status);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['done' => false, 'message' => 'تعذّر حفظ الجزء على السيرفر'], 500);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Whole file in one request. Used by the add/edit screen so a single piece of
     * content uploads directly instead of through the background tray.
     */
    public function direct(Request $request)
    {
        $this->releaseSession($request);
        @set_time_limit(0);

        try {
            [$status, $body] = ResumableUpload::storeUploaded($request->file('file'));
            return response()->json($body, $status);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['done' => false, 'message' => 'تعذّر حفظ الملف على السيرفر'], 500);
        }
    }

    /**
     * Server check (JSON) for "uploads / file manager stopped working": real write test in every
     * folder they write to (catches a full disk or exceeded file-count quota), PHP limits,
     * leftovers that take space, and the latest errors from the Laravel log.
     */
    public function health()
    {
        @set_time_limit(120);
        $mb = fn ($bytes) => $bytes === null ? null : round($bytes / 1048576, 1) . ' MB';

        $folders = [
            'chunks (أجزاء الرفع)' => storage_path('app/' . config('chunk-upload.storage.chunks', 'chunks')),
            'raw_media (الفيديوهات المرفوعة)' => storage_path('app/private/raw_media'),
            'hls (المقاطع الجاهزة)' => storage_path('app/private/hls'),
            'uploads (مدير الملفات)' => public_path('uploads'),
            'sessions' => storage_path('framework/sessions'),
            'cache' => storage_path('framework/cache'),
            'logs' => storage_path('logs'),
            'php upload tmp' => ini_get('upload_tmp_dir') ?: sys_get_temp_dir(),
        ];

        $checks = [];
        $problems = [];
        foreach ($folders as $label => $dir) {
            $row = ['path' => $dir, 'exists' => is_dir($dir), 'writable' => is_dir($dir) && is_writable($dir)];
            if ($row['writable']) {
                // a real 2 MB write: is_writable() says yes even when the quota is full
                $probe = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.health-' . bin2hex(random_bytes(4));
                $written = @file_put_contents($probe, str_repeat("\0", 2 * 1048576));
                $row['write_2mb'] = $written === 2 * 1048576 ? 'ok' : 'FAILED';
                @unlink($probe);
            }
            $free = @disk_free_space($row['exists'] ? $dir : dirname($dir));
            $row['free'] = $free === false ? null : $mb($free);
            if (!$row['exists'] || !$row['writable'] || ($row['write_2mb'] ?? '') === 'FAILED') {
                $problems[] = 'لا يمكن الكتابة في ' . $label . ' — ' . $dir;
            }
            $checks[$label] = $row;
        }

        $usage = [];
        foreach (['chunks (أجزاء الرفع)', 'raw_media (الفيديوهات المرفوعة)', 'hls (المقاطع الجاهزة)'] as $label) {
            $usage[$label] = self::folderUsage($folders[$label]);
        }

        $php = [];
        foreach (['upload_max_filesize', 'post_max_size', 'memory_limit', 'max_execution_time', 'max_input_time', 'max_file_uploads'] as $k) {
            $php[$k] = ini_get($k);
        }
        $php['version'] = PHP_VERSION;
        $chunk = ResumableUpload::chunkBytes();
        $php['upload_chunk'] = round($chunk / 1048576, 1) . ' MB';
        $php['parallel_uploads'] = ResumableUpload::parallelUploads();
        $phpLimits = array_filter([
            ResumableUpload::iniBytes('upload_max_filesize'),
            ResumableUpload::iniBytes('post_max_size'),
        ]);
        if ($phpLimits && min($phpLimits) < 3 * 1048576) {
            $problems[] = 'حد PHP الحالي أصغر من جزء الرفع. ارفع upload_max_filesize و post_max_size إلى 64M على الأقل من إعدادات PHP في لوحة الاستضافة.';
        }

        // latest errors in the Laravel log (message line only, no stack traces)
        $errors = [];
        $log = storage_path('logs/laravel.log');
        if (is_file($log) && ($fh = @fopen($log, 'rb'))) {
            $size = filesize($log);
            fseek($fh, max(0, $size - 262144));
            $tail = (string) fread($fh, 262144);
            fclose($fh);
            preg_match_all('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.{0,400})/m', $tail, $m, PREG_SET_ORDER);
            foreach (array_slice($m, -10) as $e) {
                $errors[] = $e[1] . ' ' . $e[2] . ': ' . $e[3];
            }
            $php['laravel_log_size'] = $mb($size);
        }

        if (($usage['chunks (أجزاء الرفع)']['bytes'] ?? 0) > 500 * 1048576) {
            $problems[] = 'أجزاء رفع قديمة غير مكتملة تشغل ' . $usage['chunks (أجزاء الرفع)']['size'] . ' — تُحذف تلقائياً عند بدء رفع جديد (الأقدم من 48 ساعة)';
        }

        return response()->json([
            'result' => $problems ? 'PROBLEMS' : 'OK',
            'problems' => $problems,
            'folders' => $checks,
            'usage' => $usage,
            'php' => $php,
            'ffmpeg' => \App\Jobs\ProcessEncryptedMediaJob::environmentProblem() ?? 'ok',
            'recent_errors' => $errors,
            'note' => 'مساحة القرص وعدد الملفات (Inodes) المسموح بهما في الاستضافة يظهران في لوحة Hostinger ← Hosting ← Dashboard/Usage',
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    private function releaseSession(Request $request): void
    {
        if ($request->hasSession() && $request->session()->isStarted()) {
            $request->session()->save();
        }
        if (function_exists('session_write_close')) {
            @session_write_close();
        }
    }

    /** @return array{files:int, bytes:int, size:string} */
    private static function folderUsage(string $dir): array
    {
        $files = 0;
        $bytes = 0;
        if (is_dir($dir)) {
            try {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    if ($f->isFile()) {
                        $files++;
                        $bytes += $f->getSize();
                    }
                }
            } catch (\Throwable $e) {
                // unreadable sub-folder: report what was counted
            }
        }

        return ['files' => $files, 'bytes' => $bytes, 'size' => round($bytes / 1048576, 1) . ' MB'];
    }
}
