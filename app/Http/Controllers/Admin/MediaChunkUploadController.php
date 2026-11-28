<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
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
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0750, true);
        }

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
