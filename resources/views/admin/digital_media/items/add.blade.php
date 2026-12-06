@extends('layouts.admin')

@section('title', 'إضافة وسيط رقمي')

@section('page-title')
إضافة وسيط
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted"><a href="{{ route('digital_media.items.view') }}" class="text-muted text-hover-primary">الوسائط</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">إضافة</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">إضافة وسيط رقمي</div></div>
    <div class="card-body">
        @include('admin.layout.error')
        <form method="post" action="" id="media-item-form" enctype="multipart/form-data">
            @csrf
            <ul class="nav nav-tabs nav-line-tabs mb-5 fs-6">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab_ar">العربية</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_en">English</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_source">المصدر والملف</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_meta">الإعدادات</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_hero">سلايدر الواجهة</a></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab_ar">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">العنوان عربي</label>
                        <div class="col-md-6">
                            <input type="text" name="title_ar" class="form-control" value="{{ old('title_ar') }}" required>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الوصف عربي</label>
                        <div class="col-md-6">
                            <textarea name="description_ar" class="form-control" rows="4">{{ old('description_ar') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab_en" dir="ltr">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">Title (EN)</label>
                        <div class="col-md-6">
                            <input type="text" name="title_en" class="form-control" value="{{ old('title_en') }}">
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">Description (EN)</label>
                        <div class="col-md-6">
                            <textarea name="description_en" class="form-control" rows="4">{{ old('description_en') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab_source">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">مصدر المحتوى</label>
                        <div class="col-md-6">
                            <div class="form-check form-check-custom form-check-solid mb-3">
                                <input class="form-check-input" type="radio" name="source_type" value="upload" id="src_upload" {{ old('source_type', 'upload') === 'upload' ? 'checked' : '' }}>
                                <label class="form-check-label" for="src_upload">رفع ملف ({{ ($encryption_enabled ?? true) ? 'تشفير HLS محلي' : 'بدون تشفير — تشغيل مباشر' }})</label>
                            </div>
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="radio" name="source_type" value="external" id="src_external" {{ old('source_type') === 'external' ? 'checked' : '' }}>
                                <label class="form-check-label" for="src_external">رابط خارجي (YouTube / Facebook / Instagram / TikTok / Vimeo / X / SoundCloud / Live)</label>
                            </div>
                        </div>
                    </div>

                    <div id="source_external" class="row mb-5 d-none">
                        <label class="col-md-3 col-form-label">الرابط الخارجي</label>
                        <div class="col-md-6">
                            <input type="url" name="external_url" class="form-control" value="{{ old('external_url') }}" placeholder="https://...">
                            <div class="form-text">يُعرض الفيديو داخل مشغّل الموقع نفسه دون مغادرة الصفحة: يوتيوب (وShorts)، فيسبوك (فيديو / Reels / روابط المشاركة)، إنستغرام، تيك توك، فيميو، Dailymotion، X، Google Drive، SoundCloud، أو رابط مباشر ‎.mp4 / .m3u8. المقاطع العمودية (Reels / Shorts) تُعرض بإطار عمودي تلقائياً.</div>
                        </div>
                    </div>

                    <div id="source_upload">
                        @if(!($encryption_enabled ?? true))
                        <div class="alert alert-light-info mb-5 fs-7">تشفير الوسائط معطّل من إعدادات الموقع: الملف يُنشر مباشرة بعد الحفظ ويُشغَّل بدون تشفير.</div>
                        @endif
                        <div class="row mb-5">
                            <label class="col-md-3 col-form-label">رفع فيديو / صوت</label>
                            <div class="col-md-6">
                                <div id="resumable-drop" class="border border-dashed border-gray-300 rounded p-8 text-center bg-light">
                                    <p class="mb-3">اسحب الملف هنا أو اختر من جهازك (رفع مجزّأ قابل للاستئناف)</p>
                                    <button type="button" class="btn btn-sm btn-primary" id="resumable-browse">اختيار ملف</button>
                                    <div id="upload-unsupported" class="d-none text-danger mt-3">المتصفح لا يدعم الرفع المجزّأ</div>
                                    <div class="mt-3" id="upload-filename"></div>
                                    <div class="form-text">بعد اختيار الملف يمكنك حفظ العنوان والخصائص فوراً. الرفع يكمل أسفل يسار الشاشة ويمكنك إضافة مورد آخر في الوقت نفسه.</div>
                                    <div id="upload-progress-wrap" class="d-none mt-4">
                                        <div class="progress h-20px">
                                            <div id="upload-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width:0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <div class="fs-7 mt-2" id="upload-progress-text">0%</div>
                                    </div>
                                    <div class="fs-7 mt-2" id="upload-status"></div>
                                </div>
                                <input type="hidden" name="raw_file_path" id="raw_file_path" value="{{ old('raw_file_path') }}">
                            </div>
                        </div>
                        @include('admin.digital_media.items.partials.library-media')
                    </div>

                    @include('admin.partials.image-upload', [
                        'name' => 'thumbnail',
                        'label' => 'الصورة المصغّرة / الغلاف',
                        'value' => old('thumbnail_existing'),
                        'fallbackFolder' => 'uploads/digital_media',
                        'help' => 'ارفع صورة، أو اختر لقطة من الفيديو نفسه أسفل هذا الحقل. إن تُرك فارغاً تُؤخذ لقطة تلقائياً من الفيديو عند الحفظ.',
                        'lfm' => false,
                        'sizeClass' => 'w-150px h-150px',
                    ])
                    @include('admin.digital_media.items.partials.video-frame-picker')
                </div>

                <div class="tab-pane fade" id="tab_meta">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">التصنيف</label>
                        <div class="col-md-6">
                            <select name="category_id" class="form-select" required>
                                <option value="">— اختر —</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name_ar }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">نوع الوسيط</label>
                        <div class="col-md-6">
                            <select name="media_type" class="form-select" required>
                                <option value="video" {{ old('media_type', 'video') === 'video' ? 'selected' : '' }}>فيديو</option>
                                <option value="audio" {{ old('media_type') === 'audio' ? 'selected' : '' }}>صوت</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الوسوم</label>
                        <div class="col-md-6">
                            <select name="tags[]" class="form-select" multiple data-control="select2" data-placeholder="اختر وسوماً">
                                @foreach($tags as $tag)
                                    <option value="{{ $tag->id }}" {{ in_array($tag->id, old('tags', [])) ? 'selected' : '' }}>{{ $tag->name_ar }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">قابل للشراء</label>
                        <div class="col-md-6">
                            <div class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" value="1" name="is_purchasable" id="is_purchasable" {{ old('is_purchasable') ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">السعر</label>
                        <div class="col-md-6">
                            <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ old('price') }}">
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label" for="duration">المدة</label>
                        <div class="col-md-3">
                            <input type="text" name="duration" id="duration" class="form-control" dir="ltr" inputmode="numeric" value="{{ old('duration') }}" placeholder="12:30">
                            <div class="form-text">تظهر على بطاقات الحلقات. اختيارية للملفات المرفوعة (تُحسب تلقائياً عند توفر FFmpeg)، وتُكتب يدوياً للروابط الخارجية.</div>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الترتيب</label>
                        <div class="col-md-6">
                            <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}">
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الحالة</label>
                        <div class="col-md-6">
                            <select name="status" class="form-select">
                                <option value="draft" {{ old('status', 'draft') === 'draft' ? 'selected' : '' }}>مسودة</option>
                                <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>منشور</option>
                            </select>
                        </div>
                    </div>
                </div>

                @include('admin.digital_media.items.partials.hero-fields')
            </div>

            <div class="d-flex justify-content-end mt-5">
                <a href="{{ route('digital_media.items.view') }}" class="btn btn-light me-3">إلغاء</a>
                <button type="submit" class="btn btn-primary">حفظ</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.digital_media.items.partials.form-scripts')
@endpush
