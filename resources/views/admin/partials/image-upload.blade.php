{{--
  رفع صورة مباشر بأسلوب Metronic image-input (بدون Laravel File Manager).
  @include('admin.partials.image-upload', [
      'name' => 'thumbnail',
      'label' => 'الصورة المصغّرة',
      'value' => old path or stored path,
      'preview' => optional absolute URL,
      'fallbackFolder' => 'uploads/digital_media',
      'sizeClass' => 'w-150px h-150px',
      'help' => '...',
      'lfm' => true,   // اختياري: زر «اختيار من مدير الملفات» يملأ الحقل {name}_path
  ])
--}}
@php
    $name = $name ?? 'image';
    $label = $label ?? 'الصورة';
    $value = $value ?? '';
    $preview = $preview ?? null;
    $required = !empty($required);
    $colLabel = $colLabel ?? 'col-md-3';
    $colField = $colField ?? 'col-md-6';
    $help = $help ?? 'ارفع صورة من جهازك (JPG, PNG, WEBP, GIF).';
    $sizeClass = $sizeClass ?? 'w-150px h-150px';
    $fallbackFolder = $fallbackFolder ?? null;
    $accept = $accept ?? 'image/jpeg,image/png,image/webp,image/gif';
    $inputId = $inputId ?? ($name . '_file');
    $wrapId = $wrapId ?? ($name . '_preview_wrap');
    $removeName = $removeName ?? ($name . '_remove');
    $lfm = !empty($lfm);
    $lfmPathName = $lfmPathName ?? ($name . '_path');
    $lfmPreviewId = $name . '_lfm_preview';

    if (!$preview && !empty($value)) {
        $preview = \App\Support\MediaUpload::previewUrl($value, $fallbackFolder);
    }
@endphp
<div class="row mb-5 admin-image-upload">
    <label class="{{ $colLabel }} col-form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>
    <div class="{{ $colField }}">
        <div class="d-flex flex-wrap align-items-start gap-5">
            <div class="image-input image-input-outline {{ $preview ? '' : 'image-input-empty' }}"
                 data-kt-image-input="true"
                 style="background-image: url('{{ asset('assets/metronic/media/avatars/blank.svg') }}')">
                <div class="image-input-wrapper {{ $sizeClass }}"
                     id="{{ $wrapId }}"
                     @if($preview) style="background-image: url('{{ $preview }}');" @endif></div>

                <label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                       data-kt-image-input-action="change"
                       data-bs-toggle="tooltip"
                       title="رفع صورة">
                    <i class="ki-duotone ki-pencil fs-7"><span class="path1"></span><span class="path2"></span></i>
                    <input type="file"
                           name="{{ $name }}"
                           id="{{ $inputId }}"
                           accept="{{ $accept }}"
                           {{ $required && !$preview ? 'required' : '' }}>
                    <input type="hidden" name="{{ $removeName }}" id="{{ $removeName }}" value="0">
                </label>

                <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                      data-kt-image-input-action="cancel"
                      data-bs-toggle="tooltip"
                      title="إلغاء">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </span>

                <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                      data-kt-image-input-action="remove"
                      data-bs-toggle="tooltip"
                      title="إزالة">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </span>
            </div>

            <div class="flex-grow-1" style="flex: 1 1 200px; min-width: 200px;">
                @if($lfm)
                    <button type="button"
                            class="btn btn-sm btn-light-primary mb-3"
                            data-lfm-open="1"
                            data-lfm-type="image"
                            data-input="{{ $lfmPathName }}"
                            data-preview="{{ $lfmPreviewId }}">
                        <i class="ki-duotone ki-folder-up fs-3"><span class="path1"></span><span class="path2"></span></i>
                        اختيار من مدير الملفات
                    </button>
                    <input type="hidden"
                           name="{{ $lfmPathName }}"
                           id="{{ $lfmPathName }}"
                           value="{{ old($lfmPathName) }}"
                           data-lfm-file-input="{{ $inputId }}"
                           data-lfm-remove-input="{{ $removeName }}">
                    <img id="{{ $lfmPreviewId }}" src="" alt="" class="d-none admin-lfm-preview-img" data-wrap="{{ $wrapId }}">
                    <div class="text-primary fs-8 mb-2 text-break d-none" id="{{ $lfmPathName }}_label"></div>
                @endif
                <div class="form-text">{{ $help }}</div>
                @if($value)
                    <div class="text-muted fs-8 mt-2 text-break">الحالي: {{ $value }}</div>
                    <input type="hidden" name="{{ $name }}_existing" value="{{ $value }}">
                @endif
            </div>
        </div>
    </div>
</div>
