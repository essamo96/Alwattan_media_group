@extends('layouts.admin')

@section('title', 'الإعدادات')

@section('page-title')
الإعدادات
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">إعدادات الموقع</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="card-title">
            <i class="ki-duotone ki-setting-2 fs-2 me-2"><span class="path1"></span><span class="path2"></span></i>
            إعدادات الموقع
        </div>
    </div>
    <div class="card-body">
        @include('admin.layout.error')
        <form method="post" action="" role="form" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">الإسم عربي</label>
                    <div class="col-md-9">
                        <input type="text" value="{{ $info->title_ar }}" name="title_ar" id="title" class="form-control" placeholder="الإسم">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">الإسم انجليزي</label>
                    <div class="col-md-9">
                        <input type="text" value="{{ $info->title_en }}" name="title_en" id="title" class="form-control" placeholder="name">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">الوصف عربي</label>
                    <div class="col-md-9">
                        <textarea name="description_ar" id="descs" class="form-control" rows="6" style="resize: none">{{ $info->description_ar }}</textarea>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">الوصف انجليزي</label>
                    <div class="col-md-9">
                        <textarea name="description_en" id="descs_en" class="form-control" rows="6" style="resize: none">{{ $info->description_en }}</textarea>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">الكلمات الدلالية عربي</label>
                    <div class="col-md-6">
                        <input type="text" value="{{ $info->tags_ar }}" name="tags_ar" id="tags" class="form-control" data-role="tagsinput">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">الكلمات الدلالية انجليزي</label>
                    <div class="col-md-6">
                        <input type="text" value="{{ $info->tags_en }}" name="tags_en" id="tags" class="form-control" data-role="tagsinput">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">رقم هاتف1</label>
                    <div class="col-md-9">
                        <input type="text" value="{{ $info->phone1 }}" name="phone1" id="phone1" class="form-control" placeholder="رقم هاتف1">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">رقم هاتف2</label>
                    <div class="col-md-9">
                        <input type="text" value="{{ $info->phone2 }}" name="phone2" id="phone2" class="form-control" placeholder="رقم هاتف2">
                    </div>
                </div>
                <div class="row mb-5">
                    <div class="col-md-3">
                        <label class="col-form-label">مشاريع مكتملة</label>
                        <input type="text" value="{{ $info->projects }}" name="projects" id="phone1" class="form-control" placeholder="مشاريع مكتملة">
                    </div>
                    <div class="col-md-3">
                        <label class="col-form-label">الافكار</label>
                        <input type="text" value="{{ $info->idea }}" name="idea" id="phone1" class="form-control" placeholder="الافكار">
                    </div>
                    <div class="col-md-3">
                        <label class="col-form-label">سنوات الخبرة</label>
                        <input type="text" value="{{ $info->experinace }}" name="experinace" id="phone2" class="form-control" placeholder="سنوات الخبرة">
                    </div>
                    <div class="col-md-3">
                        <label class="col-form-label">الجوائز</label>
                        <input type="text" value="{{ $info->award }}" name="award" id="phone2" class="form-control" placeholder="الجوائز">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">العنوان</label>
                    <div class="col-md-6">
                        <input type="text" value="{{ $info->address }}" name="address" id="address" class="form-control" placeholder="العنوان">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">بريد التواصل</label>
                    <div class="col-md-6">
                        <input type="text" value="{{ $info->contact_email }}" name="contact_email" id="contact_email" class="form-control" placeholder="contact_email">
                    </div>
                </div>
            </div>
            <hr class="my-8">
            <h4 class="mb-5">مشاهدات الأخبار</h4>
            @if(!\Illuminate\Support\Facades\Schema::hasColumn('settings', 'default_views'))
            <div class="alert alert-warning mb-5">خيار المشاهدات الافتراضية غير مفعّل بعد على هذا السيرفر: نفّذ <code>php artisan migrate --force</code> ثم أعد فتح الصفحة. بقية الإعدادات تُحفظ بشكل طبيعي.</div>
            @else
            <div class="row">
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">المشاهدات الافتراضية</label>
                    <div class="col-md-6">
                        <input type="number" min="0" step="1" value="{{ old('default_views', $info->default_views ?? \App\Models\News::DEFAULT_VIEWS) }}" name="default_views" id="default_views" class="form-control" placeholder="77000">
                        <div class="form-text">تُعطى للأخبار الجديدة عند ترك حقل المشاهدات فارغاً. تظهر مختصرة في الموقع (77000 = 77K). ولكل خبر رقمه الخاص من شاشة تعديل الخبر.</div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">تطبيق على كل الأخبار</label>
                    <div class="col-md-6">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" value="1" name="apply_default_views">
                        </div>
                        <div class="form-text text-danger">عند التفعيل سيُستبدل عدد مشاهدات جميع الأخبار الحالية بالرقم أعلاه عند الحفظ (بما فيها الأرقام المعدّلة يدوياً).</div>
                    </div>
                </div>
            </div>
            @endif
            <hr class="my-8">
            <h4 class="mb-5">العلامة المائية</h4>
            <div class="row">
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">تفعيل العلامة المائية</label>
                    <div class="col-md-6">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" value="1" name="watermark_enabled" {{ $info->watermark_enabled == 1 ? 'checked' : '' }}>
                        </div>
                        <div class="form-text">تُطبع على الصور تلقائياً، وتُعرض كطبقة فوق الفيديوهات (المرفوعة أو الروابط الخارجية) في الواجهة.</div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">شعار العلامة المائية</label>
                    <div class="col-md-6">
                        <input type="file" name="watermark_logo" id="wm_logo_input" class="form-control" accept="image/png,image/webp">
                        <div class="form-text">يفضّل PNG بخلفية شفافة.</div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">مكان العلامة المائية</label>
                    <div class="col-md-6">
                        <select name="watermark_position" id="wm_position" class="form-select">
                            @php
                                $positions = [
                                    'top-left' => 'أعلى اليسار', 'top' => 'أعلى المنتصف', 'top-right' => 'أعلى اليمين',
                                    'left' => 'وسط اليسار', 'center' => 'المنتصف', 'right' => 'وسط اليمين',
                                    'bottom-left' => 'أسفل اليسار', 'bottom' => 'أسفل المنتصف', 'bottom-right' => 'أسفل اليمين',
                                ];
                            @endphp
                            @foreach($positions as $value => $label)
                            <option value="{{ $value }}" {{ $info->watermark_position == $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">أو اضغط مباشرة على مكان العلامة داخل شاشة المعاينة بالأسفل.</div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">الشفافية (%)</label>
                    <div class="col-md-3">
                        <input type="number" min="10" max="100" value="{{ $info->watermark_opacity ?? 70 }}" name="watermark_opacity" id="wm_opacity" class="form-control">
                    </div>
                    <label class="col-md-2 col-form-label">الحجم (%)</label>
                    <div class="col-md-3">
                        <input type="number" min="5" max="50" value="{{ $info->watermark_size ?? 15 }}" name="watermark_size" id="wm_size" class="form-control">
                        <div class="form-text">نسبة من عرض الصورة/المشغل.</div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">معاينة</label>
                    <div class="col-md-9">
                        <div id="wm_stage" style="position:relative;max-width:520px;aspect-ratio:16/9;border-radius:8px;overflow:hidden;border:1px solid #dee2e6;background:#20232a url('{{ asset('assets/front/images/bg/3.jpg') }}') center/cover no-repeat;">
                            <div id="wm_grid" style="position:absolute;inset:0;display:grid;grid-template-columns:repeat(3,1fr);grid-template-rows:repeat(3,1fr);">
                                @php
                                    $wm_grid_positions = ['top-left','top','top-right','left','center','right','bottom-left','bottom','bottom-right'];
                                @endphp
                                @foreach($wm_grid_positions as $pos)
                                <button type="button" class="wm-zone" data-position="{{ $pos }}" title="اضغط لوضع العلامة هنا" style="border:1px dashed transparent;background:transparent;cursor:pointer;transition:background .15s;"></button>
                                @endforeach
                            </div>
                            <img id="wm_preview_logo" src="{{ \App\Support\MediaUpload::previewUrl($info->watermark_logo) }}" style="position:absolute;pointer-events:none;{{ $info->watermark_logo ? '' : 'display:none;' }}">
                            <div id="wm_no_logo" class="d-flex align-items-center justify-content-center h-100 text-white-50" style="{{ $info->watermark_logo ? 'display:none;' : '' }}">اختر شعاراً لمعاينته هنا</div>
                        </div>
                        <div class="form-text">صورة توضيحية فقط لمعاينة الشكل — النتيجة الفعلية تُطبّق على صور وفيديوهات الأخبار كما اخترتها هنا.</div>
                    </div>
                </div>
            </div>
            <hr class="my-8">
            <h4 class="mb-5">الإعلام الرقمي</h4>
            @if(!($media_settings_ready ?? false))
            <div class="alert alert-warning mb-5">إعدادات الإعلام الرقمي غير مفعّلة بعد على هذا السيرفر: نفّذ <code>php artisan migrate --force</code> ثم أعد فتح الصفحة. بقية الإعدادات تُحفظ بشكل طبيعي.</div>
            @else
            <div class="row">
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label" for="media_encryption_enabled">تفعيل تشفير فيديوهات الإعلام الرقمي</label>
                    <div class="col-md-6">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" value="1" name="media_encryption_enabled" id="media_encryption_enabled" {{ $info->mediaEncryptionEnabled() ? 'checked' : '' }} onchange="this.nextElementSibling.textContent = this.checked ? 'مفعّل' : 'غير مفعّل'">
                            <label class="form-check-label fw-semibold" style="margin-inline-start: .85rem" for="media_encryption_enabled">{{ $info->mediaEncryptionEnabled() ? 'مفعّل' : 'غير مفعّل' }}</label>
                        </div>
                        <div class="form-text">
                            <strong>مفعّل:</strong> تُشفَّر الملفات المرفوعة (AES-128 HLS عبر FFmpeg) وتُبث بروابط موقّعة قصيرة العمر.<br>
                            <strong>غير مفعّل:</strong> تُنشر الملفات المرفوعة فوراً وتُشغَّل مباشرة من الملف الأصلي بدون تشفير (مفيد إن كانت الاستضافة لا تدعم FFmpeg).
                            الملفات المشفّرة سابقاً تبقى تعمل كما هي، ويمكن تشفير أي ملف نُشر بدون تشفير لاحقاً من شاشة تعديله.
                        </div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">تشغيل فيديوهات سلايدر الواجهة</label>
                    <div class="col-md-6">
                        @php
                            $heroMode = $info->heroVideoMode();
                        @endphp
                        <div class="form-check form-check-custom form-check-solid mb-3">
                            <input class="form-check-input" type="radio" name="hero_video_mode" value="click" id="hero_mode_click" {{ $heroMode === 'click' ? 'checked' : '' }}>
                            <label class="form-check-label" for="hero_mode_click">التشغيل فقط عند الضغط على زر "تشغيل الفيديو" (موصى به — أخف على الصفحة وباقة الزائر)</label>
                        </div>
                        <div class="form-check form-check-custom form-check-solid">
                            <input class="form-check-input" type="radio" name="hero_video_mode" value="autoplay_muted" id="hero_mode_autoplay" {{ $heroMode === 'autoplay_muted' ? 'checked' : '' }}>
                            <label class="form-check-label" for="hero_mode_autoplay">تشغيل تلقائي مكتوم الصوت مع زر لتفعيل الصوت</label>
                        </div>
                        <div class="form-text">يُختار ما يظهر في السلايدر من شاشة كل وسيط: الإعلام الرقمي ← الوسائط ← تعديل ← تبويب "سلايدر الواجهة". التشغيل التلقائي يتوقف لمن فعّل "تقليل الحركة" في جهازه.</div>
                    </div>
                </div>

                <h5 class="mt-4 mb-5">شكل شرائح الفيديو في الواجهة</h5>
                @if(!($hero_display_ready ?? false))
                <div class="alert alert-warning mb-5">خيارات شعار المنصة وصوت الآلة الكاتبة غير مفعّلة بعد على هذا السيرفر: نفّذ <code>php artisan migrate --force</code> ثم أعد فتح الصفحة. (تعمل الواجهة الآن بالقيم الافتراضية.)</div>
                @else
                @php
                    $heroLogoPos = $info->heroLogoPosition();
                @endphp
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label" for="hero_logo_enabled">شعار المنصة فوق المشغّل</label>
                    <div class="col-md-6">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" value="1" name="hero_logo_enabled" id="hero_logo_enabled" {{ $info->heroLogoEnabled() ? 'checked' : '' }}>
                        </div>
                        <div class="form-text">يُستخدم شعار العلامة المائية (أعلاه) إن رُفع، وإلا شعار الموقع. يبقى ظاهراً أثناء تشغيل الفيديو.</div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">مكان الشعار</label>
                    <div class="col-md-6">
                        <div class="d-flex flex-wrap gap-3 mb-3">
                            @foreach(\App\Models\Settings::HERO_LOGO_POSITIONS as $pos => $posLabel)
                                <label class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center gap-2 px-4 py-3 {{ $heroLogoPos === $pos ? 'active' : '' }}" for="hero_logo_{{ $pos }}">
                                    <input class="form-check-input m-0" type="radio" name="hero_logo_position" value="{{ $pos }}" id="hero_logo_{{ $pos }}" {{ $heroLogoPos === $pos ? 'checked' : '' }}>
                                    <span class="fw-semibold">{{ $posLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        {{-- معاينة مصغّرة لإطار المشغّل ومكان الشعار --}}
                        <div id="hero_logo_preview" class="position-relative rounded" style="width:240px;aspect-ratio:16/9;background:linear-gradient(135deg,#0b1633,#213478);overflow:hidden">
                            <img src="{{ $info->heroLogoUrl() }}" alt="" id="hero_logo_preview_img"
                                style="position:absolute;top:8%;width:{{ $info->heroLogoSize() }}%;{{ ['top-right' => 'right:5%;', 'top' => 'left:50%;transform:translateX(-50%);', 'top-left' => 'left:5%;'][$heroLogoPos] }}">
                            <span class="position-absolute top-50 start-50 translate-middle d-inline-flex align-items-center justify-content-center rounded-circle" style="width:34px;height:34px;background:rgba(255,255,255,.2);color:#fff">▶</span>
                        </div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label" for="hero_logo_size">حجم الشعار (%)</label>
                    <div class="col-md-2">
                        <input type="number" min="6" max="30" name="hero_logo_size" id="hero_logo_size" class="form-control" value="{{ old('hero_logo_size', $info->heroLogoSize()) }}">
                    </div>
                    <div class="col-md-4 form-text pt-3">نسبة من عرض المشغّل.</div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label" for="hero_typewriter_sound">صوت الآلة الكاتبة للوصف</label>
                    <div class="col-md-6">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" value="1" name="hero_typewriter_sound" id="hero_typewriter_sound" {{ $info->heroTypewriterSound() ? 'checked' : '' }}>
                        </div>
                        <div class="form-text">يُكتب وصف شريحة الفيديو حرفاً بحرف؛ يُسمع الصوت بعد أول تفاعل للزائر مع الصفحة (سياسة المتصفحات)، ولا يُشغَّل لمن فعّل "تقليل الحركة".</div>
                    </div>
                </div>
                <script>
                (function () {
                    var img = document.getElementById('hero_logo_preview_img');
                    var size = document.getElementById('hero_logo_size');
                    var map = { 'top-right': { left: 'auto', right: '5%', transform: 'none' }, 'top': { left: '50%', right: 'auto', transform: 'translateX(-50%)' }, 'top-left': { left: '5%', right: 'auto', transform: 'none' } };
                    document.querySelectorAll('input[name="hero_logo_position"]').forEach(function (r) {
                        r.addEventListener('change', function () {
                            var m = map[r.value];
                            img.style.left = m.left; img.style.right = m.right; img.style.transform = m.transform;
                            document.querySelectorAll('input[name="hero_logo_position"]').forEach(function (o) { o.closest('label').classList.toggle('active', o.checked); });
                        });
                    });
                    size.addEventListener('input', function () { img.style.width = Math.max(6, Math.min(30, +size.value || 14)) + '%'; });
                    document.getElementById('hero_logo_enabled').addEventListener('change', function () { img.style.display = this.checked ? '' : 'none'; });
                    if (!document.getElementById('hero_logo_enabled').checked) img.style.display = 'none';
                })();
                </script>
                @endif

                <h5 class="mt-4 mb-5">قسم البودكاست في الصفحة الرئيسية</h5>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label" for="podcast_section_enabled">إظهار القسم</label>
                    <div class="col-md-6">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" value="1" name="podcast_section_enabled" id="podcast_section_enabled" {{ $info->podcastSectionEnabled() ? 'checked' : '' }}>
                        </div>
                        <div class="form-text">لا يظهر القسم إن لم توجد حلقات منشورة في التصنيف المختار.</div>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">عنوان القسم عربي</label>
                    <div class="col-md-6">
                        <input type="text" name="podcast_section_title_ar" class="form-control" maxlength="255" value="{{ old('podcast_section_title_ar', $info->podcast_section_title_ar) }}" placeholder="{{ \App\Models\Settings::DEFAULT_PODCAST_TITLE['ar'] }}">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">عنوان القسم انجليزي</label>
                    <div class="col-md-6">
                        <input type="text" name="podcast_section_title_en" class="form-control" maxlength="255" dir="ltr" value="{{ old('podcast_section_title_en', $info->podcast_section_title_en) }}" placeholder="{{ \App\Models\Settings::DEFAULT_PODCAST_TITLE['en'] }}">
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">وصف القسم عربي</label>
                    <div class="col-md-9">
                        <textarea name="podcast_section_description_ar" class="form-control" rows="3" style="resize: none">{{ old('podcast_section_description_ar', $info->podcast_section_description_ar) }}</textarea>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">وصف القسم انجليزي</label>
                    <div class="col-md-9">
                        <textarea name="podcast_section_description_en" class="form-control" rows="3" dir="ltr" style="resize: none">{{ old('podcast_section_description_en', $info->podcast_section_description_en) }}</textarea>
                    </div>
                </div>
                <div class="row mb-5">
                    <label class="col-md-3 col-form-label">مصدر الحلقات</label>
                    <div class="col-md-4">
                        <select name="podcast_section_category_id" class="form-select">
                            <option value="">كل تصنيفات البودكاست</option>
                            @foreach($media_categories as $cat)
                                <option value="{{ $cat->id }}" {{ (int) $info->podcast_section_category_id === (int) $cat->id ? 'selected' : '' }}>{{ $cat->name_ar }} ({{ \App\Models\MediaCategory::TYPES[$cat->type]['ar'] ?? $cat->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="col-md-2 col-form-label">عدد الحلقات</label>
                    <div class="col-md-2">
                        <input type="number" min="1" max="12" name="podcast_section_limit" class="form-control" value="{{ old('podcast_section_limit', $info->podcastSectionLimit()) }}">
                    </div>
                </div>
            </div>
            @endif
            <div class="d-flex justify-content-end mt-5">
                <button type="submit" class="btn btn-primary">حفظ</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script type="text/javascript">
(function () {
    var stage = document.getElementById('wm_stage');
    var logo = document.getElementById('wm_preview_logo');
    var noLogo = document.getElementById('wm_no_logo');
    var positionSelect = document.getElementById('wm_position');
    var opacityInput = document.getElementById('wm_opacity');
    var sizeInput = document.getElementById('wm_size');
    var logoInput = document.getElementById('wm_logo_input');
    var zones = document.querySelectorAll('.wm-zone');

    var posStyles = {
        'top-left': {top: '0', left: '0', right: 'auto', bottom: 'auto', transform: 'none'},
        'top': {top: '0', left: '50%', right: 'auto', bottom: 'auto', transform: 'translateX(-50%)'},
        'top-right': {top: '0', right: '0', left: 'auto', bottom: 'auto', transform: 'none'},
        'left': {top: '50%', left: '0', right: 'auto', bottom: 'auto', transform: 'translateY(-50%)'},
        'center': {top: '50%', left: '50%', right: 'auto', bottom: 'auto', transform: 'translate(-50%,-50%)'},
        'right': {top: '50%', right: '0', left: 'auto', bottom: 'auto', transform: 'translateY(-50%)'},
        'bottom-left': {bottom: '0', left: '0', right: 'auto', top: 'auto', transform: 'none'},
        'bottom': {bottom: '0', left: '50%', right: 'auto', top: 'auto', transform: 'translateX(-50%)'},
        'bottom-right': {bottom: '0', right: '0', left: 'auto', top: 'auto', transform: 'none'},
    };

    function applyMargin() {
        logo.style.margin = '3%';
    }

    function updatePosition() {
        var pos = positionSelect.value || 'bottom-right';
        var style = posStyles[pos] || posStyles['bottom-right'];
        logo.style.top = style.top || 'auto';
        logo.style.bottom = style.bottom || 'auto';
        logo.style.left = style.left || 'auto';
        logo.style.right = style.right || 'auto';
        logo.style.transform = style.transform || 'none';
        applyMargin();

        zones.forEach(function (z) {
            z.style.background = z.getAttribute('data-position') === pos ? 'rgba(13,110,253,.15)' : 'transparent';
            z.style.borderColor = z.getAttribute('data-position') === pos ? 'rgba(13,110,253,.6)' : 'transparent';
        });
    }

    function updateOpacity() {
        var val = parseInt(opacityInput.value, 10);
        if (isNaN(val)) {
            val = 70;
        }
        logo.style.opacity = Math.max(0, Math.min(100, val)) / 100;
    }

    function updateSize() {
        var val = parseInt(sizeInput.value, 10);
        if (isNaN(val)) {
            val = 15;
        }
        logo.style.width = Math.max(5, Math.min(50, val)) + '%';
    }

    zones.forEach(function (zone) {
        zone.addEventListener('click', function () {
            positionSelect.value = zone.getAttribute('data-position');
            updatePosition();
        });
    });

    positionSelect.addEventListener('change', updatePosition);
    opacityInput.addEventListener('input', updateOpacity);
    sizeInput.addEventListener('input', updateSize);

    logoInput.addEventListener('change', function (e) {
        var file = e.target.files[0];
        if (!file) {
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            logo.src = ev.target.result;
            logo.style.display = '';
            noLogo.style.display = 'none';
        };
        reader.readAsDataURL(file);
    });

    updatePosition();
    updateOpacity();
    updateSize();
})();
</script>
@endpush
