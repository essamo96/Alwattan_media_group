{{-- Pick an already-uploaded video/audio from the file manager instead of uploading it again.
     The server copies it into the private vault and encrypts it like a direct upload. --}}
@php($allowedExt = config('digital_media.allowed_extensions', []))
<div class="row mb-5">
    <label class="col-md-3 col-form-label">أو من مدير الملفات</label>
    <div class="col-md-6">
        <div class="border border-dashed border-gray-300 rounded p-5 bg-light d-flex flex-wrap align-items-center gap-3">
            <button type="button" class="btn btn-sm btn-light-primary"
                    data-lfm-open="1" data-lfm-type="file" data-input="library_media_path">
                <i class="ki-duotone ki-folder-up fs-3"><span class="path1"></span><span class="path2"></span></i>
                اختيار فيديو / صوت من مدير الملفات
            </button>
            <span class="fs-7 text-gray-700 text-break d-none" id="library_media_label"></span>
            <button type="button" class="btn btn-sm btn-icon btn-light-danger d-none" id="library_media_clear" title="إلغاء الاختيار">
                <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
            </button>
        </div>
        <input type="hidden" name="library_media_path" id="library_media_path" value="{{ old('library_media_path') }}"
               data-allowed="{{ implode(',', $allowedExt) }}">
        <div class="form-text">
            للملفات الموجودة مسبقاً في مدير الملفات ({{ implode('، ', $allowedExt) }}). تُنسخ إلى المخزن الخاص وتُشفَّر بعد الحفظ،
            ويبقى الأصل في مدير الملفات (احذفه من هناك إن أردت ألا يبقى متاحاً للعامة).
            الفيديوهات الكبيرة ارفعها بالرفع المجزّأ أعلاه.
        </div>
    </div>
</div>
