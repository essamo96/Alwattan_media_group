<?php

namespace App\Console\Commands;

use App\Models\MediaItem;
use App\Support\MediaOptimizer;
use Illuminate\Console\Command;

/**
 * Re-processes uploaded media into the fast-start format (exact 4s chunks, adaptive qualities
 * with a light 240p one for weak connections, light posters). Same work as the admin button
 * "تجهيز للتشغيل السريع" — see App\Support\MediaOptimizer.
 *
 *   php artisan media:rebuild-hls 12 15        specific items
 *   php artisan media:rebuild-hls --pending    only items that would benefit
 *   php artisan media:rebuild-hls --all        every published upload
 */
class MediaRebuildHls extends Command
{
    protected $signature = 'media:rebuild-hls {ids?* : IDs of media items} {--pending : Only items not yet in the fast-start format} {--all : Every published upload}';

    protected $description = 'Re-process uploaded media into fast-start adaptive HLS chunks';

    public function handle(): int
    {
        $ids = array_filter(array_map('intval', (array) $this->argument('ids')));

        if ($ids) {
            $items = MediaItem::where('source_type', 'upload')->whereIn('id', $ids)->orderBy('id')->get();
        } elseif ($this->option('pending')) {
            $items = MediaOptimizer::pending();
        } elseif ($this->option('all')) {
            $items = MediaItem::where('source_type', 'upload')->where('status', 'published')->orderBy('id')->get();
        } else {
            $this->error('Give item IDs, --pending or --all.');
            return self::FAILURE;
        }

        if ($items->isEmpty()) {
            $this->info('Nothing to process.');
            return self::SUCCESS;
        }

        $failures = 0;
        foreach ($items as $item) {
            $this->line('');
            $this->info('#' . $item->id . ' ' . $item->title_ar);
            $result = MediaOptimizer::optimize($item);
            $this->line('  before: ' . $result['before']);
            $this->line('  after:  ' . $result['after']);
            if ($result['ok']) {
                $this->info('  ' . $result['message']);
            } else {
                $failures++;
                $this->error('  ' . $result['message']);
            }
        }

        $this->line('');
        $failures
            ? $this->warn("Done with {$failures} failure(s); those items still play from their previous version.")
            : $this->info('Done.');

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
