<?php

namespace App\Http\Controllers\Admin;

use App\Support\MediaUpload;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Pion\Laravel\ChunkUpload\Handler\HandlerFactory;
use Pion\Laravel\ChunkUpload\Receiver\FileReceiver;

class MediaChunkUploadController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'digital_media_items';
    }

    /**
     * Receive resumable chunks into storage/app/private/raw_media.
     */
    public function upload(Request $request)
    {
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
            return $this->receiveUpload($request);
        } finally {
            restore_error_handler();
        }
    }

    private function receiveUpload(Request $request)
    {
        $receiver = new FileReceiver('file', $request, HandlerFactory::classFromRequest($request));

        if (!$receiver->isUploaded()) {
            return response()->json(['done' => false, 'message' => 'No file uploaded'], 400);
        }

        $save = $receiver->receive();

        if ($save->isFinished()) {
            return $this->saveFile($save->getFile());
        }

        $handler = $save->handler();

        return response()->json([
            'done' => $handler->getPercentageDone(),
            'status' => true,
        ]);
    }

    private function saveFile(UploadedFile $file)
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $allowed = config('digital_media.allowed_extensions', []);

        if (!in_array($extension, $allowed, true)) {
            @unlink($file->getPathname());
            return response()->json(['done' => false, 'message' => 'File type not allowed'], 422);
        }

        $dir = storage_path('app/private/raw_media');
        MediaUpload::ensureAbsoluteDirectory($dir, 0750);

        $filename = 'media_' . now()->format('YmdHis') . '_' . Str::random(8) . '.' . $extension;
        $file->move($dir, $filename);

        $relative = 'raw_media/' . $filename;

        return response()->json([
            'done' => true,
            'path' => $relative,
            'filename' => $filename,
            'original_name' => $originalName,
        ]);
    }
}
