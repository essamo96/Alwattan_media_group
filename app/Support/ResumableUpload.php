<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Accepts resumable.js / service-worker chunks and appends each one to a single
 * file as soon as the previous part is present. The admin request no longer
 * pays a second full-file copy at 99%, and fewer, larger parts mean fewer
 * PHP boots on shared hosting.
 */
class ResumableUpload
{
    /** One video, weak link: keep going up to 5 GiB. */
    public const MAX_BYTES = 5368709120;

    public static function chunkBytes(): int
    {
        $limits = array_filter([
            self::iniBytes('upload_max_filesize'),
            self::iniBytes('post_max_size'),
        ]);
        if (!$limits) {
            return 2 * 1048576;
        }
        $ceiling = min($limits);

        $room = $ceiling - (256 * 1024);
        // 8MB parts: few enough requests to stay near line speed, small enough
        // that a drop loses one part and the rest is kept. 32MB parts were
        // timing out and restarting, which made the bar look stuck.
        if ($room >= 8 * 1048576) {
            return 8 * 1048576;
        }
        if ($room >= 2 * 1048576) {
            return 2 * 1048576;
        }

        return max(512 * 1024, $room);
    }

    public static function parallelUploads(): int
    {
        // One stream. Two at once split a capped line and each ran slower
        // (about 385 KB/s alone, about 197 and 114 KB/s together).
        return 1;
    }

    /**
     * One request, one file: PHP has already stored the body, this only moves it
     * into the private vault. No chunk loop and no second copy.
     *
     * @return array{0:int,1:array<string,mixed>}
     */
    public static function storeUploaded(?UploadedFile $file): array
    {
        @set_time_limit(0);
        if (!$file) {
            return [400, ['done' => false, 'message' => 'No file uploaded']];
        }
        if (!$file->isValid()) {
            $tooLarge = in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

            return [$tooLarge ? 413 : 400, ['done' => false, 'message' => $tooLarge ? 'File exceeds server limit' : 'No file uploaded']];
        }

        $originalName = trim(str_replace(["\r", "\n", "\0"], '', (string) $file->getClientOriginalName()));
        $originalName = mb_substr($originalName, 0, 180);
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $allowed = config('digital_media.allowed_extensions', []);
        if (!in_array($extension, $allowed, true)) {
            return [422, ['done' => false, 'message' => 'File type not allowed']];
        }

        $dir = storage_path('app/private/raw_media');
        MediaUpload::ensureAbsoluteDirectory($dir, 0750);
        $filename = 'media_' . now()->format('YmdHis') . '_' . Str::random(8) . '.' . $extension;
        $file->move($dir, $filename);

        return [200, [
            'done' => true,
            'path' => 'raw_media/' . $filename,
            'filename' => $filename,
            'original_name' => $originalName,
        ]];
    }

    public static function iniBytes(string $key): int
    {
        $value = trim((string) ini_get($key));
        if ($value === '' || $value === '-1') {
            return 0;
        }
        $number = (int) $value;
        return match (strtolower(substr($value, -1))) {
            'g' => $number << 30,
            'm' => $number << 20,
            'k' => $number << 10,
            default => $number,
        };
    }

    /**
     * One small request before a large upload. Tells the browser the first
     * chunk that is still missing, so a 300MB or 5GB file on a weak line
     * continues instead of sending the whole file again.
     *
     * @return array{0:int,1:array<string,mixed>}
     */
    public static function resume(Request $request): array
    {
        $identifier = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->input('resumableIdentifier'));
        $chunkSize = (int) $request->input('resumableChunkSize', 0);
        $totalChunks = (int) $request->input('resumableTotalChunks', 0);
        if (!is_string($identifier) || $identifier === '' || strlen($identifier) > 120) {
            return [200, ['next' => 1, 'received' => 0]];
        }

        $dir = self::root() . DIRECTORY_SEPARATOR . $identifier;
        if (!is_dir($dir)) {
            return [200, ['next' => 1, 'received' => 0]];
        }

        $meta = self::readMeta($dir);
        $storedSize = (int) ($meta['chunk_size'] ?? 0);
        if ($storedSize > 0 && $chunkSize > 0 && $storedSize !== $chunkSize) {
            return [200, [
                'blocked' => true,
                'next' => (int) $meta['next'],
                'received' => (int) $meta['size'],
                'message' => 'هذا الملف يُرفع حالياً من الصفحة المفتوحة. لا تُحدّثها، فالأجزاء التي وصلت تبقى.',
            ]];
        }

        $relative = (string) ($meta['relative'] ?? '');
        if ($relative !== '' && self::isSafeRelative($relative) && is_file(storage_path('app/private/' . $relative))) {
            $body = self::doneBody($meta);
            $body['next'] = $totalChunks > 0 ? $totalChunks + 1 : (int) $meta['next'];
            $body['received'] = (int) $meta['size'];

            return [200, $body];
        }

        return [200, [
            'next' => (int) $meta['next'],
            'received' => (int) $meta['size'],
        ]];
    }

    /**
     * Cheap check used before a chunk is sent again. 200 means the bytes are
     * already stored. 204 means the browser should send them.
     *
     * @return array{0:int,1:array<string,mixed>}
     */
    public static function probe(Request $request): array
    {
        $chunkNumber = (int) $request->input('resumableChunkNumber', 0);
        $chunkSize = (int) $request->input('resumableChunkSize', 0);
        $identifier = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->input('resumableIdentifier'));
        if (!is_string($identifier) || $identifier === '' || strlen($identifier) > 120 || $chunkNumber < 1) {
            return [204, ['present' => false]];
        }

        $dir = self::root() . DIRECTORY_SEPARATOR . $identifier;
        if (!is_dir($dir)) {
            return [204, ['present' => false]];
        }

        $meta = self::readMeta($dir);
        $relative = (string) ($meta['relative'] ?? '');
        if ($relative !== '' && self::isSafeRelative($relative) && is_file(storage_path('app/private/' . $relative))) {
            return [200, self::doneBody($meta) + ['present' => true]];
        }

        $storedSize = (int) ($meta['chunk_size'] ?? 0);
        if ($storedSize > 0 && $chunkSize > 0 && $storedSize !== $chunkSize) {
            return [204, ['present' => false]];
        }

        if ($chunkNumber < (int) $meta['next']) {
            return [200, ['present' => true]];
        }

        return [204, ['present' => false]];
    }

    /**
     * @return array{0:int,1:array<string,mixed>}
     */
    public static function accept(Request $request): array
    {
        @set_time_limit(300);

        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            return [400, ['done' => false, 'message' => 'No file uploaded']];
        }

        $totalChunks = (int) $request->input('resumableTotalChunks', 1);
        $chunkNumber = (int) $request->input('resumableChunkNumber', 1);
        $totalSize = (int) $request->input('resumableTotalSize', 0);
        if ($totalSize > self::MAX_BYTES) {
            return [422, ['done' => false, 'message' => 'الحد الأعلى للملف 5 جيجابايت']];
        }
        if ($totalChunks < 1 || $totalChunks > 100000 || $chunkNumber < 1 || $chunkNumber > $totalChunks) {
            return [422, ['done' => false, 'message' => 'Invalid upload']];
        }

        $identifier = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->input('resumableIdentifier'));
        if (!is_string($identifier) || $identifier === '' || strlen($identifier) > 120) {
            return [422, ['done' => false, 'message' => 'Invalid upload']];
        }

        $originalName = trim(str_replace(["\r", "\n", "\0"], '', (string) $request->input('resumableFilename', $file->getClientOriginalName())));
        $originalName = mb_substr($originalName, 0, 180);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension() ?: '');
        $allowed = config('digital_media.allowed_extensions', []);
        if (!in_array($extension, $allowed, true)) {
            return [422, ['done' => false, 'message' => 'File type not allowed']];
        }

        $declaredCurrent = (int) $request->input('resumableCurrentChunkSize', 0);
        if ($declaredCurrent > 0 && (int) $file->getSize() !== $declaredCurrent) {
            return [422, ['done' => false, 'message' => 'Incomplete chunk']];
        }

        $dir = self::root() . DIRECTORY_SEPARATOR . $identifier;
        MediaUpload::ensureAbsoluteDirectory($dir, 0750);

        $lockPath = $dir . DIRECTORY_SEPARATOR . '.lock';
        $lock = fopen($lockPath, 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            return [500, ['done' => false, 'message' => 'السيرفر مشغول، أعد المحاولة']];
        }

        try {
            $meta = self::readMeta($dir);
            $relative = (string) ($meta['relative'] ?? '');
            $finalized = $relative !== '' && self::isSafeRelative($relative) && is_file(storage_path('app/private/' . $relative));
            if ($finalized) {
                return [200, self::doneBody($meta)];
            }

            $incomingSize = (int) $request->input('resumableChunkSize', 0);
            $storedSize = (int) ($meta['chunk_size'] ?? 0);
            if ($storedSize > 0 && $incomingSize > 0 && $storedSize !== $incomingSize) {
                return [422, ['done' => false, 'message' => 'هذا الملف يُرفع من الصفحة المفتوحة. لا تُحدّثها.']];
            } elseif ($incomingSize > 0 && $storedSize === 0) {
                $meta['chunk_size'] = $incomingSize;
                self::writeMeta($dir, $meta);
            }

            if ($chunkNumber < (int) $meta['next']) {
                if ((int) $meta['next'] > $totalChunks) {
                    return self::appendAndMaybeFinish($dir, $chunkNumber, $totalChunks, $totalSize, $extension, $originalName);
                }
                $percent = (int) floor((((int) $meta['next'] - 1) / $totalChunks) * 100);
                return [200, ['done' => min(99, $percent), 'status' => true]];
            }

            // The next part is appended straight into the growing file. Writing it
            // to a .part and copying it again doubled the disk work on every chunk.
            if ($chunkNumber === (int) $meta['next']) {
                $source = $file->getRealPath();
                if (!is_string($source) || !is_file($source)) {
                    return [400, ['done' => false, 'message' => 'No file uploaded']];
                }
                if (empty($meta['extension'])) {
                    $meta['extension'] = $extension;
                    $meta['original_name'] = $originalName;
                }
                $error = self::appendBytes($dir, $source, $meta);
                if ($error !== null) {
                    return [500, ['done' => false, 'message' => $error]];
                }
                self::writeMeta($dir, $meta);

                return self::appendAndMaybeFinish($dir, $chunkNumber, $totalChunks, $totalSize, $extension, $originalName);
            }

            $partName = $chunkNumber . '.part';
            $partPath = $dir . DIRECTORY_SEPARATOR . $partName;
            if (is_file($partPath)) {
                @unlink($partPath);
            }
            $file->move($dir, $partName);

            return self::appendAndMaybeFinish($dir, $chunkNumber, $totalChunks, $totalSize, $extension, $originalName);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Append one complete part onto building.bin. size and next advance only
     * after the written byte count matches the part.
     *
     * @param array<string,mixed> $meta
     */
    private static function appendBytes(string $dir, string $source, array &$meta): ?string
    {
        $partSize = filesize($source);
        if ($partSize === false) {
            return 'تعذّر قراءة الجزء';
        }

        $building = $dir . DIRECTORY_SEPARATOR . 'building.bin';
        if (is_file($building) && filesize($building) > (int) $meta['size']) {
            $repair = fopen($building, 'c+');
            if ($repair) {
                ftruncate($repair, (int) $meta['size']);
                fclose($repair);
            }
        }

        $out = fopen($building, 'ab');
        $in = fopen($source, 'rb');
        if (!$out || !$in) {
            if (is_resource($out)) {
                fclose($out);
            }
            if (is_resource($in)) {
                fclose($in);
            }

            return 'تعذّر تجميع الملف';
        }
        stream_copy_to_stream($in, $out);
        fflush($out);
        fclose($in);
        fclose($out);
        clearstatcache(true, $building);
        $after = (int) filesize($building);
        if ($after - (int) $meta['size'] !== (int) $partSize) {
            $fix = fopen($building, 'c+');
            if ($fix) {
                ftruncate($fix, (int) $meta['size']);
                fclose($fix);
            }

            return 'تعذّر كتابة جزء من الملف';
        }
        $meta['size'] = $after;
        $meta['next'] = (int) $meta['next'] + 1;

        return null;
    }

    /**
     * @return array{0:int,1:array<string,mixed>}
     */
    private static function appendAndMaybeFinish(
        string $dir,
        int $chunkNumber,
        int $totalChunks,
        int $totalSize,
        string $extension,
        string $originalName
    ): array {
        $meta = self::readMeta($dir);
        if (empty($meta['extension'])) {
            $meta['extension'] = $extension;
            $meta['original_name'] = $originalName;
            self::writeMeta($dir, $meta);
        }

        $relative = (string) ($meta['relative'] ?? '');
        if ($relative !== '' && self::isSafeRelative($relative) && is_file(storage_path('app/private/' . $relative))) {
            return [200, self::doneBody($meta)];
        }

        $partPath = $dir . DIRECTORY_SEPARATOR . $chunkNumber . '.part';
        if ($chunkNumber < (int) $meta['next'] && is_file($partPath)) {
            @unlink($partPath);
        }

        @set_time_limit(0);
        while ((int) $meta['next'] <= $totalChunks && is_file($dir . DIRECTORY_SEPARATOR . $meta['next'] . '.part')) {
            $part = $dir . DIRECTORY_SEPARATOR . $meta['next'] . '.part';
            $error = self::appendBytes($dir, $part, $meta);
            if ($error !== null) {
                return [500, ['done' => false, 'message' => $error]];
            }
            self::writeMeta($dir, $meta);
            @unlink($part);
        }

        if ((int) $meta['next'] <= $totalChunks) {
            $percent = (int) floor((((int) $meta['next'] - 1) / $totalChunks) * 100);
            return [200, ['done' => $percent, 'status' => true]];
        }

        if ($totalSize > 0 && (int) $meta['size'] !== $totalSize) {
            return [422, ['done' => false, 'message' => 'حجم الملف بعد التجميع غير مطابق، أعد الرفع']];
        }

        if (empty($meta['relative']) || !self::isSafeRelative((string) $meta['relative'])) {
            $filename = 'media_' . now()->format('YmdHis') . '_' . Str::random(8) . '.' . ($meta['extension'] ?: $extension);
            $meta['relative'] = 'raw_media/' . $filename;
            $meta['original_name'] = $meta['original_name'] ?? $originalName;
            self::writeMeta($dir, $meta);
        }

        $building = $dir . DIRECTORY_SEPARATOR . 'building.bin';
        $final = storage_path('app/private/' . $meta['relative']);
        MediaUpload::ensureAbsoluteDirectory(dirname($final), 0750);
        if (!is_file($final)) {
            if (!is_file($building)) {
                return [500, ['done' => false, 'message' => 'الملف المجمّع غير موجود']];
            }
            if (!@rename($building, $final)) {
                if (!@copy($building, $final)) {
                    return [500, ['done' => false, 'message' => 'تعذّر حفظ الملف النهائي']];
                }
                @unlink($building);
            }
        }

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.part') ?: [] as $leftover) {
            @unlink($leftover);
        }
        if (is_file($building)) {
            @unlink($building);
        }

        return [200, self::doneBody($meta)];
    }

    private static function isSafeRelative(string $relative): bool
    {
        return (bool) preg_match('#^raw_media/media_[A-Za-z0-9_]+\.[A-Za-z0-9]{1,8}$#', $relative);
    }

    /** @param array<string,mixed> $meta */
    private static function doneBody(array $meta): array
    {
        $relative = (string) $meta['relative'];

        return [
            'done' => true,
            'path' => $relative,
            'filename' => basename($relative),
            'original_name' => (string) ($meta['original_name'] ?? ''),
        ];
    }

    /** @return array<string,mixed> */
    private static function readMeta(string $dir): array
    {
        $path = $dir . DIRECTORY_SEPARATOR . 'meta.json';
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (!is_array($data)) {
            $data = [];
        }
        $data['next'] = max(1, (int) ($data['next'] ?? 1));
        $data['size'] = max(0, (int) ($data['size'] ?? 0));

        return $data;
    }

    /** @param array<string,mixed> $meta */
    private static function writeMeta(string $dir, array $meta): void
    {
        file_put_contents(
            $dir . DIRECTORY_SEPARATOR . 'meta.json',
            json_encode($meta, JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    private static function root(): string
    {
        $relative = trim((string) config('chunk-upload.storage.chunks', 'chunks'), '/\\');

        return storage_path('app/' . ($relative !== '' ? $relative : 'chunks'));
    }

    private static function resetPartial(string $dir): void
    {
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $item) {
            if (!is_file($item) || basename($item) === '.lock') {
                continue;
            }
            @unlink($item);
        }
    }

    /**
     * Old partials are removed after the response, and at most once an hour.
     * Doing it inside the first chunk made that request wait on disk deletes.
     */
    public static function scheduleStaleSweep(): void
    {
        $root = self::root();
        if (!is_dir($root)) {
            return;
        }
        $stamp = $root . DIRECTORY_SEPARATOR . '.sweep';
        $last = is_file($stamp) ? (int) @filemtime($stamp) : 0;
        if ($last > time() - 3600) {
            return;
        }
        @touch($stamp);
        app()->terminating(function () {
            self::clearStale();
        });
    }

    private static function clearStale(): void
    {
        $root = self::root();
        if (!is_dir($root)) {
            return;
        }
        $before = time() - 48 * 3600;
        $deadline = microtime(true) + 0.2;
        $removed = 0;
        foreach (new \DirectoryIterator($root) as $entry) {
            if (microtime(true) >= $deadline || $removed >= 30) {
                break;
            }
            if ($entry->isDot() || $entry->getFilename() === '.sweep' || $entry->getMTime() >= $before) {
                continue;
            }
            $path = $entry->getPathname();
            if ($entry->isDir()) {
                self::deleteTree($path, $deadline);
            } else {
                @unlink($path);
            }
            $removed++;
        }
    }

    private static function deleteTree(string $dir, float $deadline): void
    {
        if (microtime(true) >= $deadline) {
            return;
        }
        if (!is_dir($dir)) {
            @unlink($dir);
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if (microtime(true) >= $deadline) {
                return;
            }
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                self::deleteTree($path, $deadline);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
