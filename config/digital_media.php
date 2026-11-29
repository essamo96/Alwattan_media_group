<?php

return [
    /*
    |--------------------------------------------------------------------------
    | FFmpeg binaries
    |--------------------------------------------------------------------------
    */
    'ffmpeg_bin' => env('FFMPEG_BIN', 'ffmpeg'),
    'ffprobe_bin' => env('FFPROBE_BIN', 'ffprobe'),

    /*
    |--------------------------------------------------------------------------
    | HLS segmentation
    |--------------------------------------------------------------------------
    */
    'hls_segment_seconds' => (int) env('HLS_SEGMENT_SECONDS', 8),

    /*
    |--------------------------------------------------------------------------
    | Signed stream URL lifetime (seconds)
    |--------------------------------------------------------------------------
    */
    'stream_url_ttl' => (int) env('MEDIA_STREAM_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Signed direct-file URL lifetime (seconds)
    |--------------------------------------------------------------------------
    | Used when "media encryption" is switched off in the site settings: the
    | original upload is streamed with HTTP range requests for as long as the
    | visitor watches, so the link must outlive a viewing session.
    */
    'file_url_ttl' => (int) env('MEDIA_FILE_URL_TTL', 14400),

    /*
    |--------------------------------------------------------------------------
    | Allowed upload extensions for chunked media
    |--------------------------------------------------------------------------
    */
    'allowed_extensions' => [
        'mp4', 'mov', 'mkv', 'webm', 'avi', 'm4v',
        'mp3', 'wav', 'aac', 'm4a', 'ogg', 'flac',
    ],
];
