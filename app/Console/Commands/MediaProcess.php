<?php

namespace App\Console\Commands;

use App\Jobs\ProcessEncryptedMediaJob;
use Illuminate\Console\Command;

/**
 * Encodes one uploaded video outside the web request, so nginx does not return
 * 504 while FFmpeg is still running.
 */
class MediaProcess extends Command
{
    protected $signature = 'media:process
        {id : Media item id}
        {--plain : Split into unencrypted HLS}
        {--keep-published : Leave the item published if processing fails}';

    protected $description = 'Prepare one uploaded media item (HLS) in the CLI, outside the web request';

    public function handle(): int
    {
        $plain = (bool) $this->option('plain');
        $job = new ProcessEncryptedMediaJob(
            (int) $this->argument('id'),
            !$plain,
            $plain || (bool) $this->option('keep-published')
        );
        $job->handle();

        return self::SUCCESS;
    }
}
