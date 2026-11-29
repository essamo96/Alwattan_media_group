<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * توحيد رفع الصور من مدير الملفات (LFM) أو من ملف مرفوع مباشرة،
 * مع انشاء المجلدات وتنظيم التخزين تحت public/uploads.
 */
class MediaUpload
{
    /**
     * يضمن وجود مجلد الوجهة تحت public/ قبل move() مباشرة — public/uploads بالكامل
     * خارج git (.gitignore)، فأي سيرفر جديد/نشر جديد لا يملك هذه المجلدات فعلياً حتى
     * أول رفع يفشل بدونها.
     *
     * @param  string  $relativeFolder  مثال: uploads/partners
     */
    public static function ensureDir(string $relativeFolder): string
    {
        return self::ensureAbsoluteDirectory(public_path(trim(str_replace('\\', '/', $relativeFolder), '/')));
    }

    /**
     * Create a directory without failing when a parallel upload created it first.
     * PHP warns "mkdir(): File exists" in that race, and Laravel turns the warning
     * into an exception that aborts the upload.
     */
    public static function ensureAbsoluteDirectory(string $absolute, int $mode = 0755): string
    {
        if (is_dir($absolute)) {
            return $absolute;
        }

        File::makeDirectory($absolute, $mode, true, true);

        if (!is_dir($absolute)) {
            throw new \RuntimeException('تعذّر إنشاء مجلد الرفع');
        }

        return $absolute;
    }

    /**
     * يستورد صورة الى مجلد معيّن تحت public/.
     *
     * يدعم:
     * - UploadedFile من input type=file
     * - مسار نصي من Laravel File Manager (مثل photos/x.jpg أو /uploads/photos/x.jpg)
     *
     * @param  Request|UploadedFile|string|null  $source
     * @param  string  $destinationFolder  مثال: uploads/sliders
     * @param  string  $storeAs            filename = اسم الملف فقط | path = المسار النسبي الكامل
     * @param  string|null  $existing      القيمة الحالية في قاعدة البيانات
     * @return string|null  القيمة التي يجب حفظها في DB، او null ان لم يتغيّر شيء
     */
    public static function import($source, string $destinationFolder, string $storeAs = 'filename', ?string $existing = null): ?string
    {
        $destinationFolder = trim(str_replace('\\', '/', $destinationFolder), '/');
        $absoluteDest = self::ensureDir($destinationFolder);

        $file = null;
        $extension = null;

        if ($source instanceof Request) {
            // يُمرَّر الحقل لاحقا عبر importFromRequest
            return null;
        }

        if ($source instanceof UploadedFile && $source->isValid()) {
            $file = $source;
            $extension = $source->getClientOriginalExtension() ?: $source->guessExtension() ?: 'jpg';
        } elseif (is_string($source) && trim($source) !== '') {
            $resolved = self::resolvePublicPath($source);
            if ($resolved === null || !is_file($resolved)) {
                return $existing;
            }

            // اذا كان الملف موجودا اصلا في مجلد الوجهة، لا داعي لنسخه
            $relativeResolved = self::toPublicRelative($resolved);
            if ($storeAs === 'path' && Str::startsWith($relativeResolved, $destinationFolder . '/')) {
                return $relativeResolved;
            }
            if ($storeAs === 'filename' && dirname($relativeResolved) === $destinationFolder) {
                return basename($relativeResolved);
            }

            $extension = pathinfo($resolved, PATHINFO_EXTENSION) ?: 'jpg';
            $newName = 'image_' . time() . '_' . Str::random(4) . '.' . strtolower($extension);
            $target = $absoluteDest . DIRECTORY_SEPARATOR . $newName;
            File::copy($resolved, $target);

            return $storeAs === 'path'
                ? $destinationFolder . '/' . $newName
                : $newName;
        }

        if ($file instanceof UploadedFile) {
            $newName = 'image_' . time() . '_' . Str::random(4) . '.' . strtolower($extension);
            $file->move($absoluteDest, $newName);

            return $storeAs === 'path'
                ? $destinationFolder . '/' . $newName
                : $newName;
        }

        return $existing;
    }

    /**
     * يستخرج المصدر من الطلب (ملف مرفوع او مسار نصي من LFM).
     */
    public static function importFromRequest(
        Request $request,
        string $field,
        string $destinationFolder,
        string $storeAs = 'filename',
        ?string $existing = null
    ): ?string {
        if ($request->hasFile($field)) {
            return self::import($request->file($field), $destinationFolder, $storeAs, $existing);
        }

        $path = $request->input($field);
        if (is_string($path) && trim($path) !== '') {
            // تجاهل القيمة ان كانت نفسها الموجودة مسبقا (لا اعادة نسخ)
            if ($existing !== null && self::pathsEqual($path, $existing, $destinationFolder, $storeAs)) {
                return $existing;
            }
            return self::import($path, $destinationFolder, $storeAs, $existing);
        }

        return $existing;
    }

    /**
     * تطبيع مسار مدير الملفات للحفظ المباشر (اخبار / خدمات / عقارات).
     * يعيد مسارا نسبيا يبدأ بـ uploads/ او كما جاء من LFM تحت uploads.
     */
    public static function normalizeLfmPath(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = trim(str_replace('\\', '/', $path));
        $path = preg_replace('#^https?://[^/]+/#i', '', $path);
        $path = ltrim($path, '/');

        if (Str::startsWith($path, 'public/')) {
            $path = substr($path, 7);
        }

        // LFM يعيد غالبا photos/... نسبة لجذر القرص (public/uploads)
        if (!Str::startsWith($path, 'uploads/')) {
            if (Str::startsWith($path, 'photos/') || Str::startsWith($path, 'files/')) {
                $path = 'uploads/' . $path;
            }
        }

        return $path;
    }

    /**
     * رفع صورة من محرر CKEditor الى uploads/ckeditor/YYYY/MM.
     *
     * @return array{url:string,fileName:string,path:string}
     */
    public static function storeCkeditorUpload(UploadedFile $file): array
    {
        $subdir = 'uploads/ckeditor/' . date('Y') . '/' . date('m');
        $absolute = self::ensureDir($subdir);

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $fileName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $fileName = ($fileName !== '' ? $fileName : 'image') . '_' . time() . '.' . $extension;

        $file->move($absolute, $fileName);
        $relative = $subdir . '/' . $fileName;

        return [
            'path' => $relative,
            'fileName' => $fileName,
            'url' => asset($relative),
        ];
    }

    /**
     * رابط معاينة مناسب للعرض في لوحة التحكم.
     */
    public static function previewUrl(?string $stored, ?string $fallbackFolder = null): ?string
    {
        if ($stored === null || trim($stored) === '') {
            return null;
        }

        $stored = str_replace('\\', '/', trim($stored));

        if (preg_match('#^https?://#i', $stored)) {
            return $stored;
        }

        $relative = ltrim($stored, '/');
        if ($fallbackFolder && !Str::contains($relative, '/')) {
            $relative = trim($fallbackFolder, '/') . '/' . $relative;
        }

        if (is_file(public_path($relative))) {
            return asset($relative);
        }

        // محاولة تحت uploads/
        if (!Str::startsWith($relative, 'uploads/') && is_file(public_path('uploads/' . $relative))) {
            return asset('uploads/' . $relative);
        }

        return asset($relative);
    }

    protected static function resolvePublicPath(string $path): ?string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = preg_replace('#^https?://[^/]+/#i', '', $path);
        $path = ltrim($path, '/');

        $candidates = [
            public_path($path),
            public_path('uploads/' . $path),
        ];

        // ان بدأ بـ uploads/ مسبقا
        if (Str::startsWith($path, 'uploads/')) {
            $candidates[] = public_path($path);
        } else {
            // LFM disk root = public/uploads → photos/x.jpg
            $candidates[] = public_path('uploads/' . $path);
        }

        // Confine to public/: a path like "../.env" would otherwise resolve outside it and be
        // copied into public uploads by import(), exposing private files.
        $publicRoot = rtrim(str_replace('\\', '/', (string) realpath(public_path())), '/') . '/';
        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if ($real === false || !is_file($real)) {
                continue;
            }
            if (str_starts_with(str_replace('\\', '/', $real), $publicRoot)) {
                return $real;
            }
        }

        return null;
    }

    /**
     * Copies a media file chosen in the file manager (public/uploads/...) into the private
     * vault (storage/app/private/raw_media) so it can be HLS-encrypted like a direct upload.
     *
     * @return string|null  relative path on the "private" disk (raw_media/...), or null if invalid
     */
    public static function importLibraryMedia(string $path, array $allowedExtensions): ?string
    {
        $resolved = self::resolvePublicPath(self::normalizeLfmPath($path) ?? $path);
        if ($resolved === null) {
            return null;
        }

        $uploadsRoot = rtrim(str_replace('\\', '/', (string) realpath(public_path('uploads'))), '/') . '/';
        if (!str_starts_with(str_replace('\\', '/', $resolved), $uploadsRoot)) {
            return null;
        }

        $extension = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
            return null;
        }

        $dir = self::ensureAbsoluteDirectory(storage_path('app/private/raw_media'), 0750);

        $filename = 'media_' . date('YmdHis') . '_' . Str::random(8) . '.' . $extension;
        File::copy($resolved, $dir . DIRECTORY_SEPARATOR . $filename);

        return 'raw_media/' . $filename;
    }

    /** True when $path points to an existing image file inside public/ (file-manager pick). */
    public static function isLibraryImage(?string $path): bool
    {
        if ($path === null || trim($path) === '') {
            return false;
        }
        $resolved = self::resolvePublicPath(self::normalizeLfmPath($path) ?? $path);
        if ($resolved === null) {
            return false;
        }
        return in_array(strtolower(pathinfo($resolved, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    protected static function toPublicRelative(string $absolute): string
    {
        $absolute = str_replace('\\', '/', $absolute);
        foreach ([public_path(), (string) realpath(public_path())] as $public) {
            $public = str_replace('\\', '/', $public);
            if ($public !== '' && Str::startsWith($absolute, $public)) {
                return ltrim(substr($absolute, strlen($public)), '/');
            }
        }
        return ltrim($absolute, '/');
    }

    protected static function pathsEqual(string $incoming, string $existing, string $destinationFolder, string $storeAs): bool
    {
        $a = self::normalizeLfmPath($incoming) ?? $incoming;
        $b = $existing;

        if ($storeAs === 'filename' && !Str::contains($b, '/')) {
            $b = trim($destinationFolder, '/') . '/' . $b;
        }

        $a = ltrim(str_replace('\\', '/', $a), '/');
        $b = ltrim(str_replace('\\', '/', $b), '/');

        return $a === $b || basename($a) === basename($b);
    }
}
