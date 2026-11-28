{{--
  منتقي صور موحّد بأسلوب Metronic image-input + Laravel File Manager.
  الاستخدام:
  @include('admin.partials.image-picker', [
      'name' => 'image',
      'label' => 'الصورة',
      'value' => old('image', $info->image ?? ''),
      'preview' => $previewUrl ?? null,
      'folderHint' => 'sliders',
      'required' => false,
      'colLabel' => 'col-md-3',
      'colField' => 'col-md-6',
  ])
--}}
@php
    $name = $name ?? 'image';
    $label = $label ?? 'الصورة';
    $inputId = $inputId ?? ($name . '_path');
    $previewId = $previewId ?? ($name . '_preview');
    $btnId = $btnId ?? ($name . '_lfm');
    $value = $value ?? old($name, '');
    $preview = $preview ?? null;
    $required = !empty($required);
    $colLabel = $colLabel ?? 'col-md-3';
    $colField = $colField ?? 'col-md-6';
    $help = $help ?? 'اختر صورة من مدير الملفات أو ارفع صورة جديدة من نافذة المدير.';
    $sizeClass = $sizeClass ?? 'w-125px h-125px';
    $fallbackFolder = $fallbackFolder ?? null;

    if (!$preview && !empty($value)) {
        $preview = \App\Support\MediaUpload::previewUrl($value, $fallbackFolder);
    }
@endphp
<div class="row mb-5 admin-image-picker" data-lfm-type="image">
    <label class="{{ $colLabel }} col-form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>
    <div class="{{ $colField }}">
        <div class="d-flex flex-wrap align-items-start gap-5">
            <div class="image-input image-input-outline {{ $preview ? '' : 'image-input-empty' }}"
                 data-kt-image-input="true"
                 style="background-image: url('{{ asset('assets/metronic/media/avatars/blank.svg') }}')">
                <div class="image-input-wrapper {{ $sizeClass }} admin-image-preview-wrap"
                     id="{{ $previewId }}_wrap"
                     @if($preview) style="background-image: url('{{ $preview }}');" @endif></div>

                <label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                       data-kt-image-input-action="change"
                       data-bs-toggle="tooltip"
                       title="اختيار من مدير الملفات"
                       id="{{ $btnId }}"
                       data-input="{{ $inputId }}"
                       data-preview="{{ $previewId }}"
                       data-lfm-open="1"
                       data-lfm-type="image">
                    <i class="ki-duotone ki-pencil fs-7"><span class="path1"></span><span class="path2"></span></i>
                </label>

                <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow admin-image-picker-clear"
                      data-kt-image-input-action="cancel"
                      data-bs-toggle="tooltip"
                      title="إلغاء"
                      data-input="{{ $inputId }}"
                      data-preview="{{ $previewId }}"
                      data-wrap="{{ $previewId }}_wrap">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </span>

                <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow admin-image-picker-clear"
                      data-kt-image-input-action="remove"
                      data-bs-toggle="tooltip"
                      title="إزالة"
                      data-input="{{ $inputId }}"
                      data-preview="{{ $previewId }}"
                      data-wrap="{{ $previewId }}_wrap">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </span>
            </div>

            <div class="flex-grow-1" style="min-width: 220px;">
                <div class="input-group input-group-solid">
                    <span class="input-group-text">
                        <i class="ki-duotone ki-picture fs-3 text-primary"><span class="path1"></span><span class="path2"></span></i>
                    </span>
                    <input type="text"
                           class="form-control form-control-solid"
                           name="{{ $name }}"
                           id="{{ $inputId }}"
                           value="{{ $value }}"
                           placeholder="مسار الصورة المصغّرة"
                           {{ $required ? 'required' : '' }}
                           readonly>
                    <button type="button"
                            class="btn btn-primary"
                            id="{{ $btnId }}_btn"
                            data-input="{{ $inputId }}"
                            data-preview="{{ $previewId }}"
                            data-lfm-open="1"
                            data-lfm-type="image">
                        <i class="ki-duotone ki-folder-up fs-2"><span class="path1"></span><span class="path2"></span></i>
                        مدير الملفات
                    </button>
                </div>
                <div class="form-text mt-2">{{ $help }}</div>
            </div>
        </div>

        <img id="{{ $previewId }}" src="{{ $preview ?: '' }}" alt=""
             class="d-none admin-lfm-preview-img"
             data-wrap="{{ $previewId }}_wrap">
    </div>
</div>
