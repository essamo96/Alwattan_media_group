@extends('layouts.admin')

@section('title', 'تعديل تصنيف إعلام رقمي')

@section('page-title')
تعديل تصنيف
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted"><a href="{{ route('digital_media.categories.view') }}" class="text-muted text-hover-primary">تصنيفات الإعلام الرقمي</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">{{ $info->name_ar }}</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">تعديل تصنيف</div></div>
    <div class="card-body">
        @include('admin.layout.error')
        <form method="post" action="">
            @csrf
            <ul class="nav nav-tabs nav-line-tabs mb-5 fs-6" role="tablist">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab_ar">العربية</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_en">English</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_meta">الإعدادات</a></li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab_ar" role="tabpanel">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الاسم عربي</label>
                        <div class="col-md-6">
                            <input type="text" name="name_ar" class="form-control" value="{{ old('name_ar', $info->name_ar) }}" required>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الوصف عربي</label>
                        <div class="col-md-6">
                            <textarea name="description_ar" class="form-control" rows="4">{{ old('description_ar', $info->description_ar) }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab_en" role="tabpanel" dir="ltr">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">Name (EN)</label>
                        <div class="col-md-6">
                            <input type="text" name="name_en" class="form-control" value="{{ old('name_en', $info->name_en) }}">
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">Description (EN)</label>
                        <div class="col-md-6">
                            <textarea name="description_en" class="form-control" rows="4">{{ old('description_en', $info->description_en) }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab_meta" role="tabpanel">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">النوع</label>
                        <div class="col-md-6">
                            <select name="type" class="form-select" required>
                                @foreach($types as $key => $label)
                                    <option value="{{ $key }}" {{ old('type', $info->type) == $key ? 'selected' : '' }}>{{ $label['ar'] }} / {{ $label['en'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">Slug</label>
                        <div class="col-md-6">
                            <input type="text" name="slug" class="form-control" value="{{ old('slug', $info->slug) }}">
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الترتيب</label>
                        <div class="col-md-6">
                            <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $info->sort_order) }}">
                        </div>
                    </div>
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الحالة</label>
                        <div class="col-md-6">
                            <div class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" value="1" name="is_active" {{ old('is_active', $info->is_active) ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-5">
                <a href="{{ route('digital_media.categories.view') }}" class="btn btn-light me-3">إلغاء</a>
                <button type="submit" class="btn btn-primary">حفظ</button>
            </div>
        </form>
    </div>
</div>
@endsection
