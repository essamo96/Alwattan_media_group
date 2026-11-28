<?php

namespace App\Console\Commands;

use App\Jobs\ProcessEncryptedMediaJob;
use Illuminate\Console\Command;

/**
 * Diagnoses whether this server can encrypt uploaded media (FFmpeg + process functions).
 * NOTE: CLI PHP and web PHP can have different disable_functions on shared hosting; with
 * QUEUE_DRIVER=sync the job runs under the web PHP.
 */
class MediaCheckFfmpeg extends Command
{
    protected $signature = 'media:check-ffmpeg';

    protected $description = 'Check that FFmpeg and PHP process functions are available for media encryption';

    public function handle(): int
    {
        $this->line('PHP ' . PHP_VERSION . ' (' . PHP_SAPI . ')   QUEUE_DRIVER=' . config('queue.default'));

        foreach (['proc_open', 'exec', 'shell_exec'] as $fn) {
            $ok = ProcessEncryptedMediaJob::functionUsable($fn);
            $this->line(sprintf('  %-11s %s', $fn, $ok ? '<info>enabled</info>' : '<error>disabled</error>'));
        }

        foreach (['ffmpeg' => 'digital_media.ffmpeg_bin', 'ffprobe' => 'digital_media.ffprobe_bin'] as $name => $key) {
            try {
                $path = ProcessEncryptedMediaJob::resolveBinary((string) config($key, $name), $name);
                $this->line("  {$name}: <info>{$path}</info>");
            } catch (\Throwable $e) {
                $this->line("  {$name}: <error>not found</error>  (" . config($key) . ')');
            }
        }

        $problem = ProcessEncryptedMediaJob::environmentProblem();
        if ($problem) {
            $this->error('Media encryption cannot run here: ' . $problem);
            return self::FAILURE;
        }

        $this->info('OK — media encryption can run in this PHP environment.');
        return self::SUCCESS;
    }
}
