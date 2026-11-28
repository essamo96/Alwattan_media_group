<?php

namespace App\Http\Controllers\Admin;

use App\Jobs\ProcessEncryptedMediaJob;
use App\Models\MediaCategory;
use App\Models\MediaItem;
use App\Models\Tag;
use App\Support\MediaUpload;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class MediaItemsController extends AdminController
{
    const INSERT_SUCCESS_MESSAGE = 'نجاح، تم الإضافة بنجاح';
    const UPDATE_SUCCESS = 'نجاح، تم التعديل بنجاح';
    const DELETE_SUCCESS = 'نجاح، تم الحذف بنجاح';
    const EXECUTION_ERROR = 'عذراً، حدث خطأ أثناء تنفيذ العملية';
    const NOT_FOUND = 'عذراً، لا يمكن العثور على البيانات';

    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'digital_media_items';
    }

    public function getIndex()
    {
        parent::$data['categories'] = (new MediaCategory())->getAllActive();
        return view('admin.digital_media.items.view', parent::$data);
    }

    public function getList(Request $request)
    {
        $title = $request->get('name');
        $status = $request->get('status');
        $categoryId = $request->get('category_id');

        $rows = (new MediaItem())->getSearch($title, $status, $categoryId);

        $datatable = DataTables::of($rows);

        $datatable->editColumn('title_ar', fn ($row) => e($row->title_ar ?: 'N/A'));

        $datatable->editColumn('category', function ($row) {
            return e(optional($row->category)->name_ar ?: '—');
        });

        $datatable->editColumn('media_type', function ($row) {
            return $row->media_type === 'audio' ? 'صوت' : 'فيديو';
        });

        $datatable->editColumn('source_type', function ($row) {
            return $row->source_type === 'external' ? 'خارجي' : 'رفع';
        });

        $datatable->editColumn('status', function ($row) {
            return view('admin.digital_media.items.parts.status', [
                'status' => $row->status,
                'error' => $row->processing_error,
            ])->render();
        });

        $datatable->addColumn('sort_handle', function ($row) {
            return '<span class="btn btn-sm btn-light sort-handle cursor-move" data-id="' . e(Crypt::encrypt($row->id)) . '"><i class="ki-duotone ki-abstract-14 fs-4"><span class="path1"></span><span class="path2"></span></i></span>';
        });

        $datatable->addColumn('actions', function ($row) {
            return view('admin.digital_media.items.parts.actions', ['id' => $row->id])->render();
        });

        $datatable->rawColumns(['status', 'sort_handle', 'actions']);
        return $datatable->make(true);
    }

    public function getAdd()
    {
        parent::$data['categories'] = (new MediaCategory())->getAllActive();
        parent::$data['tags'] = Tag::orderBy('name_ar')->get();
        return view('admin.digital_media.items.add', parent::$data);
    }

    public function postAdd(Request $request)
    {
        $payload = $this->validatedPayload($request);
        if ($payload instanceof \Illuminate\Http\RedirectResponse) {
            return $payload;
        }

        [$data, $tagIds] = $payload;

        $item = MediaItem::create($data);
        if (!$item) {
            $request->session()->flash('danger', self::EXECUTION_ERROR);
            return redirect(route('digital_media.items.add'))->withInput();
        }

        $item->tags()->sync($tagIds);

        $processingError = null;
        if ($item->source_type === 'upload' && !empty($item->raw_file_path)) {
            $processingError = $this->startProcessing($item);
        } elseif ($item->source_type === 'external') {
            $item->update(['status' => 'published']);
        }

        $this->flashSaved($request, self::INSERT_SUCCESS_MESSAGE, $processingError);
        return redirect(route('digital_media.items.view'));
    }

    public function getEdit(Request $request, $id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.items.view'));
        }

        $info = MediaItem::with('tags')->find($id);
        if (!$info) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.items.view'));
        }

        parent::$data['info'] = $info;
        parent::$data['categories'] = (new MediaCategory())->getAllActive();
        parent::$data['tags'] = Tag::orderBy('name_ar')->get();
        parent::$data['selected_tags'] = $info->tags->pluck('id')->all();
        return view('admin.digital_media.items.edit', parent::$data);
    }

    public function postEdit(Request $request, $id)
    {
        try {
            $encryptedId = $id;
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.items.view'));
        }

        $info = MediaItem::find($id);
        if (!$info) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.items.view'));
        }

        $payload = $this->validatedPayload($request, $encryptedId, $info);
        if ($payload instanceof \Illuminate\Http\RedirectResponse) {
            return $payload;
        }

        [$data, $tagIds] = $payload;
        $shouldProcess = $info->source_type === 'upload'
            && !empty($data['raw_file_path'])
            && $data['raw_file_path'] !== $info->raw_file_path;

        if (!$info->update($data)) {
            $request->session()->flash('danger', self::EXECUTION_ERROR);
            return redirect(route('digital_media.items.edit', ['id' => $encryptedId]))->withInput();
        }

        $info->tags()->sync($tagIds);

        $processingError = null;
        if ($shouldProcess) {
            $info->update(['hls_playlist_path' => null, 'encryption_key_path' => null]);
            $processingError = $this->startProcessing($info);
        } elseif ($info->source_type === 'external' && $info->status === 'draft') {
            $info->update(['status' => 'published']);
        }

        $this->flashSaved($request, self::UPDATE_SUCCESS, $processingError);
        return redirect(route('digital_media.items.view'));
    }

    public function postDelete(Request $request)
    {
        try {
            $id = Crypt::decrypt($request->get('id'));
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Decode']);
        }

        $info = MediaItem::find($id);
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        $this->cleanupStorage($info);

        if ($info->delete()) {
            return response()->json(['status' => 'success', 'message' => self::DELETE_SUCCESS]);
        }

        return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
    }

    public function postSort(Request $request)
    {
        $order = $request->get('order', []);
        if (!is_array($order) || empty($order)) {
            return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
        }

        foreach ($order as $index => $encryptedId) {
            try {
                $id = Crypt::decrypt($encryptedId);
            } catch (DecryptException $e) {
                continue;
            }
            MediaItem::where('id', $id)->update(['sort_order' => (int) $index + 1]);
        }

        return response()->json(['status' => 'success', 'message' => self::UPDATE_SUCCESS]);
    }

    /**
     * @return array{0: array, 1: array}|\Illuminate\Http\RedirectResponse
     */
    private function validatedPayload(Request $request, ?string $encryptedId = null, ?MediaItem $existing = null)
    {
        $data = $request->only([
            'category_id', 'title_ar', 'title_en', 'description_ar', 'description_en',
            'source_type', 'external_url', 'media_type', 'raw_file_path',
            'duration', 'price', 'sort_order', 'status',
        ]);

        $data['is_purchasable'] = $request->boolean('is_purchasable');
        $data['sort_order'] = (int) ($data['sort_order'] ?? ($existing->sort_order ?? 0));
        $data['price'] = $data['is_purchasable'] ? ($data['price'] ?? null) : null;
        $data['status'] = $data['status'] ?? ($existing->status ?? 'draft');

        $rules = [
            'category_id' => 'required|exists:media_categories,id',
            'title_ar' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'source_type' => 'required|in:upload,external',
            'media_type' => 'required|in:video,audio',
            'external_url' => 'nullable|required_if:source_type,external|url|max:1000',
            'raw_file_path' => 'nullable|string|max:500',
            'thumbnail' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'thumbnail_path' => 'nullable|string|max:500',
            'library_media_path' => 'nullable|string|max:500',
            'price' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer',
            'status' => 'nullable|in:draft,processing,published,failed',
        ];

        $libraryPath = trim((string) $request->input('library_media_path', ''));
        if (($data['source_type'] ?? '') === 'upload' && empty($data['raw_file_path']) && $libraryPath === '' && !$existing) {
            $rules['raw_file_path'] = 'required|string|max:500';
        }

        $validator = Validator::make($request->all(), $rules, [
            'raw_file_path.required' => 'اختر ملف الفيديو / الصوت: ارفعه من جهازك أو اختره من مدير الملفات.',
        ]);

        $redirectRoute = $encryptedId
            ? route('digital_media.items.edit', ['id' => $encryptedId])
            : route('digital_media.items.add');

        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect($redirectRoute)->withInput();
        }

        // Media picked from the file manager: copy it into the private vault and encrypt it
        // like a chunked upload. A fresh chunked upload in the same submit takes precedence.
        if (($data['source_type'] ?? '') === 'upload' && empty($data['raw_file_path']) && $libraryPath !== '') {
            $imported = MediaUpload::importLibraryMedia($libraryPath, config('digital_media.allowed_extensions', []));
            if ($imported === null) {
                $request->session()->flash('danger', 'ملف الوسائط المختار من مدير الملفات غير موجود أو نوعه غير مدعوم.');
                return redirect($redirectRoute)->withInput();
            }
            $data['raw_file_path'] = $imported;
        }

        // Keep existing raw path when editing without a new upload
        if ($existing && empty($data['raw_file_path'])) {
            unset($data['raw_file_path']);
        }

        // Thumbnail: a device upload wins, else a file-manager pick (thumbnail_path),
        // else keep the current image.
        $existingThumb = $existing->thumbnail ?? null;
        $thumbnailPath = trim((string) $request->input('thumbnail_path', ''));
        if ($request->boolean('thumbnail_remove') && !$request->hasFile('thumbnail') && $thumbnailPath === '') {
            $data['thumbnail'] = null;
        } else {
            if (!$request->hasFile('thumbnail') && $thumbnailPath !== '' && !MediaUpload::isLibraryImage($thumbnailPath)) {
                $request->session()->flash('danger', 'الصورة المختارة من مدير الملفات غير موجودة أو ليست صورة (JPG / PNG / WEBP / GIF).');
                return redirect($redirectRoute)->withInput();
            }
            $imported = $request->hasFile('thumbnail')
                ? MediaUpload::importFromRequest($request, 'thumbnail', 'uploads/digital_media', 'path', $existingThumb)
                : ($thumbnailPath !== ''
                    ? MediaUpload::import($thumbnailPath, 'uploads/digital_media', 'path', $existingThumb)
                    : null);
            if ($imported !== null) {
                $data['thumbnail'] = $imported;
            } elseif ($existingThumb) {
                $data['thumbnail'] = $existingThumb;
            } else {
                unset($data['thumbnail']);
            }
        }

        $tagIds = array_values(array_filter(array_map('intval', (array) $request->get('tags', []))));

        return [$data, $tagIds];
    }

    private function cleanupStorage(MediaItem $item): void
    {
        $disk = Storage::disk('private');
        if ($item->raw_file_path && $disk->exists($item->raw_file_path)) {
            $disk->delete($item->raw_file_path);
        }
        $hlsDir = 'hls/' . $item->id;
        if ($disk->exists($hlsDir)) {
            $disk->deleteDirectory($hlsDir);
        }
    }

    /**
     * Queue (or, with QUEUE_DRIVER=sync, run) the HLS encryption job.
     * Returns the failure reason when processing could not run, so the admin sees it.
     */
    private function startProcessing(MediaItem $item): ?string
    {
        if ($problem = ProcessEncryptedMediaJob::environmentProblem()) {
            // no point dispatching: the raw file stays, the item can be re-processed later
            $item->update(['status' => 'failed', 'processing_error' => $problem]);
            return $problem;
        }

        $item->update(['status' => 'processing', 'processing_error' => null]);
        ProcessEncryptedMediaJob::dispatch($item->id);

        $item->refresh();
        return $item->status === 'failed' ? ($item->processing_error ?: 'فشلت معالجة الملف') : null;
    }

    private function flashSaved(Request $request, string $successMessage, ?string $processingError): void
    {
        if ($processingError) {
            $request->session()->flash('warning', 'تم حفظ المحتوى، لكن تعذّرت معالجة الفيديو: ' . $processingError);
            return;
        }
        $request->session()->flash('success', $successMessage);
    }
}
