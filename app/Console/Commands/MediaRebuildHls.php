<?php

namespace App\Console\Commands;

use App\Jobs\ProcessEncryptedMediaJob;
use App\Models\MediaItem;
use App\Support\MediaPlayback;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Re-processes uploaded media into fast-start chunks (2s opening chunks, exact keyframes,
 * adaptive 360p/720p). Videos encrypted earlier are rebuilt from their own encrypted chunks
 * (decrypted and joined losslessly) — no original upload is needed — and stay encrypted.
 * Each video keeps playing from its current version until the new one is complete.
 *
 *   php artisan media:rebuild-hls 12 15     specific items
 *   php artisan media:rebuild-hls --all     every uploaded video/audio
 */
class MediaRebuildHls extends Command
{
    protected $signature = 'media:rebuild-hls {ids?* : IDs of media items} {--all : Every uploaded video/audio}';

    protected $description = 'Re-process uploaded media into fast-start adaptive HLS chunks';

    public function handle(): int
    {
        if ($problem = ProcessEncryptedMediaJob::environmentProblem()) {
            $this->error($problem);
            return self::FAILURE;
        }

        $ids = array_filter(array_map('intval', (array) $this->argument('ids')));
        if (!$ids && !$this->option('all')) {
            $this->error('Give item IDs or --all.');
            return self::FAILURE;
        }

        $items = MediaItem::where('source_type', 'upload')
            ->where(fn ($q) => $q->whereNotNull('hls_playlist_path')->orWhereNotNull('raw_file_path'))
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            $this->warn('No uploaded media to process.');
            return self::SUCCESS;
        }

        $failures = 0;
        foreach ($items as $item) {
            $this->line('');
            $this->info('#' . $item->id . ' ' . $item->title_ar);
            $this->line('  before: ' . $this->describe($item));

            // keep each item's protection: encrypted stays encrypted; a never-chunked original
            // follows the current site setting
            $encrypt = !empty($item->encryption_key_path)
                || (empty($item->hls_playlist_path) && MediaPlayback::encryptionEnabled());

            $extracted = null;
            try {
                if (!$item->hasDirectFile() || !Storage::disk('private')->exists($item->raw_file_path)) {
                    $this->line('  original not on disk: rebuilding it from the current chunks…');
                    $extracted = ProcessEncryptedMediaJob::rebuildSourceFromHls($item);
                    $item->update(['raw_file_path' => $extracted]);
                }

                $this->line('  processing (' . ($encrypt ? 'encrypted' : 'plain') . ')…');
                ProcessEncryptedMediaJob::dispatchSync($item->id, $encrypt, true);
                $item->refresh();

                if ($item->processing_error) {
                    throw new \RuntimeException($item->processing_error);
                }
                $this->line('  after:  ' . $this->describe($item));
            } catch (Throwable $e) {
                $failures++;
                $this->error('  failed: ' . mb_substr($e->getMessage(), 0, 400));
                // a temporary rebuilt original must not linger as a "direct file"
                $item->refresh();
                if ($extracted && $item->raw_file_path === $extracted) {
                    Storage::disk('private')->delete($extracted);
                    $item->update(['raw_file_path' => null]);
                }
            }
        }

        $this->line('');
        $failures
            ? $this->warn("Done with {$failures} failure(s); those items still play from their previous version.")
            : $this->info('Done.');

        return $failures ? self::FAILURE : self::SUCCESS;
    }

    /** "master, 2 qualities, first chunk 2.0s / 120 KB, encrypted" */
    private function describe(MediaItem $item): string
    {
        $disk = Storage::disk('private');
        $entry = (string) $item->hls_playlist_path;
        if ($entry === '' || !$disk->exists($entry)) {
            return $item->hasDirectFile() ? 'original file only (no chunks)' : 'nothing playable';
        }

        $content = $disk->get($entry);
        $media = $entry;
        $qualities = 1;
        if (str_contains($content, '#EXT-X-STREAM-INF')) {
            preg_match_all('/#EXT-X-STREAM-INF:[^\n]*\r?\n(\S+)/', $content, $m);
            $qualities = count($m[1]);
            $media = dirname($entry) . '/' . ($m[1][0] ?? '');
        }
        if (!$disk->exists($media)) {
            return 'playlist incomplete';
        }
        $text = $disk->get($media);
        preg_match('/#EXTINF:([\d.]+),\s*\r?\n(\S+)/', $text, $first);
        $chunks = preg_match_all('/#EXTINF:/', $text);
        $firstSize = isset($first[2]) && $disk->exists(dirname($media) . '/' . $first[2])
            ? round($disk->size(dirname($media) . '/' . $first[2]) / 1024) . ' KB'
            : '?';

        return sprintf(
            '%s, %d %s, %d chunks, first chunk %ss / %s%s',
            $qualities > 1 ? 'adaptive' : 'single quality',
            $qualities,
            $qualities > 1 ? 'qualities' : 'quality',
            $chunks,
            isset($first[1]) ? round((float) $first[1], 1) : '?',
            $firstSize,
            $item->encryption_key_path ? ', encrypted' : ', not encrypted'
        );
    }
}
