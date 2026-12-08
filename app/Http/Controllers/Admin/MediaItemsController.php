<?php

namespace App\Http\Controllers\Admin;

use App\Jobs\ProcessEncryptedMediaJob;
use App\Models\MediaCategory;
use App\Models\MediaItem;
use App\Models\Tag;
use App\Support\MediaOptimizer;
use App\Support\MediaPlayback;
use App\Support\MediaUpload;
use App\Support\ResponsiveImage;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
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
        // videos still in the old (slow-start) format: offered for one-click preparation
        parent::$data['optimize_pending'] = MediaOptimizer::pending()->map(fn ($item) => [
            'id' => Crypt::encrypt($item->id),
            'title' => $item->title_ar,
        ])->values();
        return view('admin.digital_media.items.view', parent::$data);
    }

    public function getList(Request $request)
    {
        $title = $request->get('name');
        $subtitle = trim((string) $request->get('subtitle', ''));
        $status = $request->get('status');
        $categoryId = $request->get('category_id');

        $heroReady = Schema::hasColumn('media_items', 'show_in_hero_slider');
        $heroOnly = $heroReady && $request->boolean('hero_only');
        $rows = (new MediaItem())->getSearch($title, $status, $categoryId, $heroOnly, $subtitle !== '' ? $subtitle : null);
        $canOrder = auth()->user()->can('admin.digital_media_items.sort')
            || auth()->user()->can('admin.digital_media_items.edit');

        $datatable = DataTables::of($rows);

        $datatable->editColumn('title_ar', function ($row) {
            $html = e($row->title_ar ?: 'N/A');
            if ($row->show_in_hero_slider) {
                $html .= ' <span class="badge badge-light-primary ms-2" title="يظهر في سلايدر فيديوهات الواجهة الرئيسية (ترتيب ' . (int) $row->hero_sort_order . ')">سلايدر الرئيسية</span>';
            }
            if ($row->status === 'published' && $row->source_type === 'upload' && empty($row->encryption_key_path)
                && ($row->hasDirectFile() || !empty($row->hls_playlist_path))) {
                $html .= ' <span class="badge badge-light-warning ms-1" title="نُشر بدون تشفير أثناء تعطيل التشفير من الإعدادات">غير مشفّر</span>';
            }
            return $html;
        });

        $datatable->addColumn('subtitle', function ($row) {
            $text = trim((string) ($row->hero_subtitle_ar ?? ''));
            if ($text === '') {
                return '<span class="text-muted">—</span>';
            }

            return '<span class="d-inline-block text-truncate" style="max-width:220px" title="' . e($text) . '">' . e($text) . '</span>';
        });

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
                'awaiting' => $row->source_type === 'upload' && $row->status === 'draft' && empty($row->raw_file_path),
            ])->render();
        });

        $datatable->addColumn('thumbnail', function ($row) {
            return view('admin.digital_media.items.parts.thumbnail', [
                'url' => $row->thumbnail ? $row->thumbnailUrl() : null,
                'edit' => route('digital_media.items.edit', ['id' => rawurlencode(Crypt::encrypt($row->id))]),
                'preview' => route('digital_media.items.preview', ['id' => rawurlencode(Crypt::encrypt($row->id))]),
            ])->render();
        });

        $datatable->addColumn('sort_handle', function ($row) use ($canOrder) {
            if (!$canOrder) {
                return '';
            }
            return '<span class="btn btn-sm btn-light sort-handle" data-id="' . e(Crypt::encrypt($row->id)) . '" title="اسحب للترتيب" style="cursor:grab"><i class="ki-duotone ki-abstract-14 fs-4"><span class="path1"></span><span class="path2"></span></i></span>';
        });

        $datatable->addColumn('ordering', function ($row) use ($canOrder, $heroReady) {
            return view('admin.digital_media.items.parts.ordering', [
                'id' => Crypt::encrypt($row->id),
                'sort' => (int) $row->sort_order,
                'hero' => (int) ($row->hero_sort_order ?? 0),
                'inHero' => $heroReady && (bool) $row->show_in_hero_slider,
                'heroReady' => $heroReady,
                'canOrder' => $canOrder,
            ])->render();
        });

        $datatable->addColumn('actions', function ($row) {
            $description = trim(html_entity_decode(strip_tags((string) $row->description_ar), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $base = \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getLocalizedURL('ar', route('digital_media.public'));
            $url = $base . (str_contains($base, '?') ? '&' : '?') . 'media=' . $row->id;

            return view('admin.digital_media.items.parts.actions', [
                'id' => $row->id,
                'copy' => [
                    'title' => (string) ($row->title_ar ?: ''),
                    'description' => $description,
                    'url' => $url,
                ],
            ])->render();
        });

        $datatable->rawColumns(['title_ar', 'subtitle', 'status', 'thumbnail', 'sort_handle', 'ordering', 'actions']);
        return $datatable->make(true);
    }

    /**
     * Playable source for the list preview, opened in a modal on the same page.
     */
    public function preview(Request $request, $id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            return response()->json(['ok' => false, 'message' => self::NOT_FOUND], 404);
        }

        $item = MediaItem::find($id);
        if (!$item) {
            return response()->json(['ok' => false, 'message' => self::NOT_FOUND], 404);
        }

        $payload = [
            'ok' => true,
            'title' => $item->title_ar ?: $item->title_en ?: '',
            'subtitle' => trim((string) ($item->hero_subtitle_ar ?? '')),
            'media_type' => $item->media_type,
            'kind' => 'none',
            'url' => null,
            'mime' => null,
            'poster' => $item->thumbnail ? $item->thumbnailUrl() : null,
            'orientation' => 'landscape',
        ];

        if ($stream = MediaPlayback::stream($item)) {
            $payload['kind'] = $stream['type'];
            $payload['url'] = $stream['type'] === 'hls' ? ($stream['playlist'] ?? null) : ($stream['file'] ?? null);
            $payload['mime'] = $stream['mime'] ?? null;
        } elseif ($item->source_type === 'external' && $item->external_url) {
            $ext = MediaPlayback::external($item->external_url);
            $payload['kind'] = $ext['kind'];
            $payload['url'] = $ext['url'];
            $payload['mime'] = $ext['mime'] ?? null;
            $payload['orientation'] = $ext['orientation'] ?? 'landscape';
        }

        if (!$payload['url'] || $payload['kind'] === 'none') {
            $payload['ok'] = false;
            $payload['message'] = 'لا تتوفر معاينة بعد. تظهر المعاينة بعد نشر الملف أو عند وجود رابط خارجي صالح.';
        } elseif ($payload['kind'] === 'link') {
            $payload['ok'] = false;
            $payload['message'] = 'هذا الرابط لا يُشغَّل داخل الصفحة. يمكن فتحه من شاشة التعديل.';
        }

        return response()->json($payload)->header('Cache-Control', 'no-store, private');
    }

    public function getAdd()
    {
        parent::$data['categories'] = (new MediaCategory())->getAllActive();
        parent::$data['tags'] = Tag::orderBy('name_ar')->get();
        $this->shareFormFlags();
        return view('admin.digital_media.items.add', parent::$data);
    }

    public function postAdd(Request $request)
    {
        $payload = $this->validatedPayload($request);
        if ($payload instanceof \Symfony\Component\HttpFoundation\Response) {
            return $payload;
        }

        [$data, $tagIds] = $payload;
        if ($request->boolean('defer_upload') && ($data['source_type'] ?? '') === 'upload' && empty($data['raw_file_path'])) {
            $data['status'] = 'draft';
        }

        $item = MediaItem::create($data);
        if (!$item) {
            $request->session()->flash('danger', self::EXECUTION_ERROR);
            return redirect(route('digital_media.items.add'))->withInput();
        }

        $item->tags()->sync($tagIds);

        $processingError = null;
        if ($item->source_type === 'upload' && !empty($item->raw_file_path)) {
            $processingError = MediaPlayback::encryptionEnabled()
                ? $this->startProcessing($item)
                : $this->publishDirect($item);
        } elseif ($item->source_type === 'external') {
            $item->update(['status' => 'published']);
        }

        $this->warmPoster($item);
        if ($request->boolean('defer_upload')) {
            return $this->backgroundSaved($item);
        }
        $this->flashSaved($request, self::INSERT_SUCCESS_MESSAGE, $processingError ?? $this->externalLinkProblem($item), $item->status === 'processing');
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
        $this->shareFormFlags();
        parent::$data['needs_optimizing'] = MediaOptimizer::needsOptimizing($info);
        parent::$data['media_state'] = $info->source_type === 'upload' ? MediaOptimizer::describe($info) : null;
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
        if ($payload instanceof \Symfony\Component\HttpFoundation\Response) {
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
        $encryption = MediaPlayback::encryptionEnabled();
        if ($shouldProcess) {
            if ($encryption) {
                $info->update(['hls_playlist_path' => null, 'encryption_key_path' => null]);
                $processingError = $this->startProcessing($info);
            } else {
                $processingError = $this->publishDirect($info);
            }
        } elseif ($info->source_type === 'upload' && $info->hasDirectFile()) {
            if ($encryption && $request->boolean('encrypt_now')) {
                // original published unencrypted earlier: encrypt it now that encryption is on
                // (it keeps playing from its current version until the encrypted one is ready)
                $processingError = $this->startProcessing($info, true);
            } elseif (!$encryption && $info->status === 'failed') {
                // encryption failed (e.g. no FFmpeg on the host) and is now off: publish the original
                $processingError = $this->publishDirect($info);
            }
        } elseif ($info->source_type === 'external' && $info->status === 'draft') {
            $info->update(['status' => 'published']);
        }

        $this->warmPoster($info);
        if ($request->boolean('defer_upload')) {
            return $this->backgroundSaved($info);
        }
        $this->flashSaved($request, self::UPDATE_SUCCESS, $processingError ?? $this->externalLinkProblem($info), $info->status === 'processing');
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

    /**
     * "تجهيز للتشغيل السريع": re-process one uploaded video into the fast-start format (AJAX, one
     * item per request so long videos never hit a single huge request).
     */
    public function postOptimize(Request $request, $id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND], 404);
        }

        $item = MediaItem::find($id);
        if (!$item || $item->source_type !== 'upload') {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND], 404);
        }

        $result = MediaOptimizer::optimize($item);

        return response()->json([
            'status' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
            'before' => $result['before'],
            'after' => $result['after'],
        ]);
    }

    public function postSort(Request $request)
    {
        $field = $request->input('field') === 'hero_sort_order' ? 'hero_sort_order' : 'sort_order';
        if ($field === 'hero_sort_order' && !Schema::hasColumn('media_items', 'hero_sort_order')) {
            return response()->json(['status' => 'error', 'message' => 'ترتيب السلايدر غير مفعّل بعد. نفّذ ترحيل قاعدة البيانات ثم أعد المحاولة.']);
        }

        $singleId = $request->input('id');
        if ($singleId) {
            try {
                $id = Crypt::decrypt($singleId);
            } catch (DecryptException $e) {
                return response()->json(['status' => 'error', 'message' => 'Error Decode']);
            }
            $item = MediaItem::find($id);
            if (!$item) {
                return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
            }
            $value = max(0, min(9999, (int) $request->input('value', 0)));
            $item->update([$field => $value]);
            return response()->json(['status' => 'success', 'message' => self::UPDATE_SUCCESS]);
        }

        $order = $request->get('order', []);
        if (!is_array($order) || empty($order)) {
            return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
        }

        $start = max(0, (int) $request->input('start', 0));
        foreach ($order as $index => $encryptedId) {
            try {
                $id = Crypt::decrypt($encryptedId);
            } catch (DecryptException $e) {
                continue;
            }
            MediaItem::where('id', $id)->update([$field => $start + (int) $index + 1]);
        }

        return response()->json(['status' => 'success', 'message' => self::UPDATE_SUCCESS]);
    }

    /**
     * @return array{0: array, 1: array}|\Illuminate\Http\RedirectResponse
     */
    /** Light WebP posters generated now, so the first visitor never waits for them. */
    private function warmPoster(MediaItem $item): void
    {
        $item->refresh();
        if ($item->thumbnail) {
            ResponsiveImage::set($item->thumbnail);
        }
    }

    private function validatedPayload(Request $request, ?string $encryptedId = null, ?MediaItem $existing = null)
    {
        $data = $request->only([
            'category_id', 'title_ar', 'title_en', 'description_ar', 'description_en',
            'source_type', 'external_url', 'media_type', 'raw_file_path',
            'price', 'sort_order', 'status',
        ]);

        // "mm:ss", "h:mm:ss" or plain seconds; empty keeps the stored/probed value
        $duration = self::parseDuration($request->input('duration'));
        if ($duration !== null) {
            $data['duration'] = $duration;
        } elseif (trim((string) $request->input('duration', '')) === '' && $request->has('duration') && $existing) {
            $data['duration'] = null;
        }

        // homepage video slider (columns may not exist yet on a server deployed by FTP)
        if (Schema::hasColumn('media_items', 'show_in_hero_slider')) {
            $data['show_in_hero_slider'] = $request->boolean('show_in_hero_slider');
            $data['hero_sort_order'] = (int) $request->input('hero_sort_order', $existing->hero_sort_order ?? 0);
            $data['hero_subtitle_ar'] = trim((string) $request->input('hero_subtitle_ar', '')) ?: null;
            $data['hero_subtitle_en'] = trim((string) $request->input('hero_subtitle_en', '')) ?: null;
        }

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
            'duration' => ['nullable', 'regex:/^\s*(\d+:)?\d{1,3}(:\d{1,2})?\s*$/'],
            'hero_sort_order' => 'nullable|integer|min:0|max:9999',
            'hero_subtitle_ar' => 'nullable|string|max:255',
            'hero_subtitle_en' => 'nullable|string|max:255',
        ];

        $libraryPath = trim((string) $request->input('library_media_path', ''));
        if (($data['source_type'] ?? '') === 'upload' && empty($data['raw_file_path']) && $libraryPath === '' && !$existing && !$request->boolean('defer_upload')) {
            $rules['raw_file_path'] = 'required|string|max:500';
        }

        $validator = Validator::make($request->all(), $rules, [
            'raw_file_path.required' => 'اختر ملف الفيديو / الصوت: ارفعه من جهازك أو اختره من مدير الملفات.',
            'duration.regex' => 'صيغة المدة غير صحيحة: اكتبها بالثواني (95) أو بصيغة دقائق:ثواني (12:30) أو ساعات:دقائق:ثواني (1:05:00).',
        ]);

        $redirectRoute = $encryptedId
            ? route('digital_media.items.edit', ['id' => $encryptedId])
            : route('digital_media.items.add');

        if ($validator->fails()) {
            return $this->inputError($request, $validator->messages(), $redirectRoute);
        }

        // Media picked from the file manager: copy it into the private vault and encrypt it
        // like a chunked upload. A fresh chunked upload in the same submit takes precedence.
        if (($data['source_type'] ?? '') === 'upload' && empty($data['raw_file_path']) && $libraryPath !== '') {
            $imported = MediaUpload::importLibraryMedia($libraryPath, config('digital_media.allowed_extensions', []));
            if ($imported === null) {
                return $this->inputError($request, 'ملف الوسائط المختار من مدير الملفات غير موجود أو نوعه غير مدعوم.', $redirectRoute);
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
                return $this->inputError($request, 'الصورة المختارة من مدير الملفات غير موجودة أو ليست صورة (JPG / PNG / WEBP / GIF).', $redirectRoute);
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

        // No cover image: take one frame from the uploaded video so the slider is not blank.
        $chosenThumb = array_key_exists('thumbnail', $data) ? $data['thumbnail'] : ($existing->thumbnail ?? null);
        $mediaType = $data['media_type'] ?? ($existing->media_type ?? null);
        $rawForPoster = $data['raw_file_path'] ?? ($existing->raw_file_path ?? null);
        if ($mediaType === 'video' && empty($chosenThumb) && !$request->boolean('thumbnail_remove') && $rawForPoster) {
            $poster = ProcessEncryptedMediaJob::posterFromRaw($rawForPoster);
            if ($poster) {
                $data['thumbnail'] = $poster;
            }
        }

        $tagIds = array_values(array_filter(array_map('intval', (array) $request->get('tags', []))));

        return [$data, $tagIds];
    }

    /** "1:05:00" / "12:30" / "95" → seconds; null for empty or invalid input. */
    private static function parseDuration($value): ?int
    {
        $value = trim((string) $value);
        if ($value === '' || !preg_match('/^(\d+:)?\d{1,3}(:\d{1,2})?$/', $value)) {
            return null;
        }
        $seconds = 0;
        foreach (explode(':', $value) as $part) {
            $seconds = $seconds * 60 + (int) $part;
        }
        return $seconds > 0 ? $seconds : null;
    }

    private function shareFormFlags(): void
    {
        parent::$data['encryption_enabled'] = MediaPlayback::encryptionEnabled();
        parent::$data['hero_columns'] = Schema::hasColumn('media_items', 'show_in_hero_slider');
    }

    /**
     * Media encryption is switched off in the site settings: publish the uploaded
     * original as-is (played through the signed direct-file route), no FFmpeg needed.
     * Returns null (no error) so the admin sees the normal success message.
     */
    private function publishDirect(MediaItem $item): ?string
    {
        $disk = Storage::disk('private');
        if (empty($item->raw_file_path) || !$disk->exists($item->raw_file_path)) {
            $problem = 'الملف الأصلي غير موجود على السيرفر، ارفعه مرة أخرى.';
            $item->update(['status' => 'failed', 'processing_error' => $problem]);
            return $problem;
        }

        // an older encrypted rendition would no longer match the new original
        $hlsDir = 'hls/' . $item->id;
        if ($disk->exists($hlsDir)) {
            $disk->deleteDirectory($hlsDir);
        }

        $item->update([
            'status' => 'published',
            'processing_error' => null,
            'hls_playlist_path' => null,
            'encryption_key_path' => null,
        ]);

        // fast start: plain chunks when FFmpeg is available (the original plays meanwhile)
        $this->chunkPlain($item->fresh());

        return null;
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
    private function startProcessing(MediaItem $item, bool $keepPublished = false): ?string
    {
        if ($problem = ProcessEncryptedMediaJob::environmentProblem()) {
            // no point dispatching: the raw file stays, the item can be re-processed later
            $item->update($keepPublished
                ? ['processing_error' => $problem]
                : ['status' => 'failed', 'processing_error' => $problem]);
            return $problem;
        }

        if (!$keepPublished) {
            $item->update(['status' => 'processing', 'processing_error' => null]);
        }
        // Do not encode inside this request: a long video outlives nginx and the
        // browser is left on "504 Gateway Time-out".
        ProcessEncryptedMediaJob::dispatchBackground($item->id, true, $keepPublished);

        return null;
    }

    /**
     * Encryption off: split the already-published original into plain (unencrypted) chunks so it
     * starts fast. Without FFmpeg it simply keeps playing from the original file.
     */
    private function chunkPlain(MediaItem $item): void
    {
        if (ProcessEncryptedMediaJob::environmentProblem()) {
            return;
        }
        ProcessEncryptedMediaJob::dispatchBackground($item->id, false, true);
    }

    /**
     * The browser finished a background upload and now links that file to the saved item.
     */
    public function postAttach(Request $request)
    {
        try {
            $id = Crypt::decrypt($request->input('id'));
        } catch (DecryptException $e) {
            return response()->json(['ok' => false, 'message' => 'تعذّر التعرف على المحتوى'], 422);
        }

        $item = MediaItem::find($id);
        if (!$item) {
            return response()->json(['ok' => false, 'message' => self::NOT_FOUND], 404);
        }

        $path = str_replace('\\', '/', trim((string) $request->input('path', '')));
        $allowed = implode('|', array_map('preg_quote', config('digital_media.allowed_extensions', [])));
        if ($allowed === '' || !preg_match('#^raw_media/media_[A-Za-z0-9_]+\.(' . $allowed . ')$#i', $path)) {
            return response()->json(['ok' => false, 'message' => 'مسار الملف غير مقبول'], 422);
        }
        if (!Storage::disk('private')->exists($path)) {
            return response()->json(['ok' => false, 'message' => 'الملف المرفوع غير موجود على السيرفر'], 422);
        }

        $previous = $item->raw_file_path;
        $item->update([
            'source_type' => 'upload',
            'raw_file_path' => $path,
            'hls_playlist_path' => null,
            'encryption_key_path' => null,
            'processing_error' => null,
        ]);
        if ($previous && $previous !== $path && Storage::disk('private')->exists($previous)) {
            Storage::disk('private')->delete($previous);
        }

        $item = $item->fresh();
        if (MediaPlayback::encryptionEnabled()) {
            $this->startProcessing($item);
        } else {
            $this->publishDirect($item);
        }

        return response()->json(['ok' => true, 'status' => $item->fresh()->status]);
    }

    private function backgroundSaved(MediaItem $item)
    {
        return response()->json([
            'ok' => true,
            'id' => Crypt::encrypt($item->id),
            'title' => $item->title_ar ?: $item->title_en,
            'add_url' => route('digital_media.items.add'),
        ]);
    }

    private function inputError(Request $request, $messages, string $redirectRoute)
    {
        if ($request->boolean('defer_upload')) {
            $text = $messages instanceof \Illuminate\Support\MessageBag ? $messages->first() : (string) $messages;
            return response()->json(['ok' => false, 'message' => $text ?: 'تعذّر حفظ البيانات'], 422);
        }
        $request->session()->flash('danger', $messages);
        return redirect($redirectRoute)->withInput();
    }

    private function flashSaved(Request $request, string $successMessage, ?string $processingError, bool $background = false): void
    {
        if ($processingError) {
            $prefix = str_starts_with($processingError, 'الرابط الخارجي') ? 'تم حفظ المحتوى، لكن ' : 'تم حفظ المحتوى، لكن تعذّرت معالجة الفيديو: ';
            $request->session()->flash('warning', $prefix . $processingError);
            return;
        }
        if ($background) {
            $successMessage .= ' تجهيز الفيديو يجري في الخلفية ولن يعلق الصفحة. حدّث قائمة الوسائط بعد قليل لترى الحالة.';
        }
        $request->session()->flash('success', $successMessage);
    }

    /**
     * External links play inside the site's player; checking here also resolves a share link
     * (facebook.com/share/…, fb.watch…) once, so the first visitor does not wait for it.
     */
    private function externalLinkProblem(MediaItem $item): ?string
    {
        if ($item->source_type !== 'external' || empty($item->external_url)) {
            return null;
        }
        $ext = MediaPlayback::external($item->external_url);
        if ($ext['kind'] !== 'link') {
            return null;
        }
        if (!empty($ext['unresolved'])) {
            return 'الرابط الخارجي رابط مشاركة من فيسبوك لا يمكن عرضه داخل الموقع. افتح الرابط في المتصفح وانسخ عنوان الفيديو نفسه '
                . '(مثل facebook.com/reel/… أو facebook.com/…/videos/…) ثم ضعه مكانه ليُعرض داخل مشغّل الموقع.';
        }
        return 'الرابط الخارجي ليس من منصة فيديو مدعومة، فسيظهر للزائر زر لفتحه على موقعه الأصلي بدلاً من تشغيله داخل الموقع.';
    }
}
