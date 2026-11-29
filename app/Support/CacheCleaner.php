<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Clears every server-side cache that can serve stale code/config after a deploy,
 * and recreates the upload folders that deploys never ship (public/uploads is excluded).
 * Used by the admin "مسح الكاش" button and the deploy webhook.
 */
class CacheCleaner
{
    private const UPLOAD_DIRS = [
        'photos', 'files', 'ckeditor', 'og',
        'partners', 'advertisements', 'gallery', 'achievements', 'digital_media',
    ];

    /**
     * @return array<int, array{step:string, ok:bool, error?:string}>
     */
    public static function clear(): array
    {
        $steps = [
            'الواجهات (views)' => fn () => Artisan::call('view:clear'),
            'الإعدادات (config)' => fn () => Artisan::call('config:clear'),
            'التخزين المؤقت (cache)' => fn () => Artisan::call('cache:clear'),
            'المسارات (routes)' => fn () => Artisan::call('route:clear'),
            'كاش الصلاحيات' => fn () => app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions(),
            'كاش PHP (OPcache)' => function () {
                // compiled PHP kept in memory can keep running old code after an FTP upload
                if (function_exists('opcache_reset') && ini_get('opcache.enable')) {
                    opcache_reset();
                }
            },
            'مجلدات الرفع' => function () {
                foreach (self::UPLOAD_DIRS as $dir) {
                    MediaUpload::ensureDir('uploads/' . $dir);
                }
            },
        ];

        $report = [];
        foreach ($steps as $label => $run) {
            try {
                $run();
                $report[] = ['step' => $label, 'ok' => true];
            } catch (Throwable $e) {
                report($e);
                $report[] = ['step' => $label, 'ok' => false, 'error' => $e->getMessage()];
            }
        }

        return $report;
    }
}
