<?php

return [
    /*
    |--------------------------------------------------------------------------
    | FFmpeg binaries
    |--------------------------------------------------------------------------
    */
    'ffmpeg_bin' => env('FFMPEG_BIN', 'ffmpeg'),
    'ffprobe_bin' => env('FFPROBE_BIN', 'ffprobe'),

    // CPU threads FFmpeg may use while preparing a video (0 = all cores). On shared hosting a
    // video conversion using every core starves the web server: uploads and pages get their
    // connection reset. FFmpeg also runs at low priority (nice) on Linux.
    'ffmpeg_threads' => (int) env('FFMPEG_THREADS', 2),

    /*
    |--------------------------------------------------------------------------
    | HLS segmentation
    |--------------------------------------------------------------------------
    */
    // Chunk length in seconds (keyframes are forced every 2s, so use an even number).
    // Shorter = faster start but more requests; 4 is a good balance.
    'hls_segment_seconds' => (int) env('HLS_SEGMENT_SECONDS', 4),

    /*
    |--------------------------------------------------------------------------
    | Adaptive qualities (short side in px => max video bitrate in kbps)
    |--------------------------------------------------------------------------
    | The player starts on the lightest one and moves up when the connection
    | allows. Qualities above the source size are skipped (never upscaled).
    */
    'hls_renditions' => [
        144 => 200,   // very weak connections (~300–500 kbps, 2G/EDGE, poor signal): keeps playing
        240 => 400,   // weak connections (3G, crowded networks)
        360 => 900,
        720 => 2800,
    ],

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
