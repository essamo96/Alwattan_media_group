{{-- تبويب "سلايدر الواجهة": اختيار الوسيط لسلايدر فيديوهات الصفحة الرئيسية (يظهر قبل السلايدر الحالي) --}}
@php($heroInfo = $info ?? null)
<div class="tab-pane fade" id="tab_hero">
    @if(!($hero_columns ?? false))
        <div class="alert alert-warning">خيارات سلايدر الواجهة غير مفعّلة بعد على هذا السيرفر: نفّذ <code>php artisan migrate --force</code> ثم أعد فتح الصفحة.</div>
    @else
        <div class="alert alert-light-primary d-flex align-items-start mb-6">
            <i class="ki-duotone ki-information-5 fs-2 text-primary me-3 mt-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
            <div class="fs-7">
                يظهر سلايدر الفيديوهات أعلى الصفحة الرئيسية قبل السلايدر الحالي، ويعرض الفيديوهات <strong>المنشورة</strong> المحددة هنا فقط
                (الوسائط الصوتية لا تظهر فيه). إن لم يُحدَّد أي فيديو يختفي السلايدر ويظهر السلايدر الحالي مباشرة.
                طريقة التشغيل (تلقائي مكتوم / عند الضغط) تُضبط من إعدادات الموقع.
            </div>
        </div>
        <div class="row mb-5">
            <label class="col-md-3 col-form-label" for="show_in_hero_slider">إظهار في سلايدر الواجهة الرئيسية</label>
            <div class="col-md-6">
                <div class="form-check form-switch form-check-custom form-check-solid">
                    <input class="form-check-input" type="checkbox" value="1" name="show_in_hero_slider" id="show_in_hero_slider"
                        {{ old('show_in_hero_slider', optional($heroInfo)->show_in_hero_slider) ? 'checked' : '' }}>
                </div>
            </div>
        </div>
        <div class="row mb-5">
            <label class="col-md-3 col-form-label" for="hero_sort_order">الترتيب في السلايدر</label>
            <div class="col-md-3">
                <input type="number" min="0" max="9999" name="hero_sort_order" id="hero_sort_order" class="form-control"
                    value="{{ old('hero_sort_order', optional($heroInfo)->hero_sort_order ?? 0) }}">
                <div class="form-text">الأصغر يظهر أولاً.</div>
            </div>
        </div>
        <div class="row mb-5">
            <label class="col-md-3 col-form-label" for="hero_subtitle_ar">العنوان الفرعي عربي</label>
            <div class="col-md-6">
                <input type="text" maxlength="255" name="hero_subtitle_ar" id="hero_subtitle_ar" class="form-control"
                    value="{{ old('hero_subtitle_ar', optional($heroInfo)->hero_subtitle_ar) }}" placeholder="مثال: قصص نجاح من فعالية أصوات من غزة">
                <div class="form-text">يظهر تحت العنوان الرئيسي في السلايدر. إن تُرك فارغاً يُعرض اسم التصنيف. الوصف المختصر يؤخذ من وصف الوسيط.</div>
            </div>
        </div>
        <div class="row mb-5">
            <label class="col-md-3 col-form-label" for="hero_subtitle_en">Subtitle (EN)</label>
            <div class="col-md-6">
                <input type="text" maxlength="255" name="hero_subtitle_en" id="hero_subtitle_en" class="form-control" dir="ltr"
                    value="{{ old('hero_subtitle_en', optional($heroInfo)->hero_subtitle_en) }}">
            </div>
        </div>
    @endif
</div>
