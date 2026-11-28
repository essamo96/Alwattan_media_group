@extends('layouts.admin')

@section('title', 'تعديل وسم')

@section('page-title')
تعديل وسم
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted"><a href="{{ route('digital_media.tags.view') }}" class="text-muted text-hover-primary">الوسوم</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">{{ $info->name_ar }}</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">تعديل وسم</div></div>
    <div class="card-body">
        @include('admin.layout.error')
        <form method="post" action="">
            @csrf
            <ul class="nav nav-tabs nav-line-tabs mb-5 fs-6">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab_ar">العربية</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_en">English</a></li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab_ar">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">الاسم عربي</label>
                        <div class="col-md-6">
                            <input type="text" name="name_ar" class="form-control" value="{{ old('name_ar', $info->name_ar) }}" required>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab_en" dir="ltr">
                    <div class="row mb-5">
                        <label class="col-md-3 col-form-label">Name (EN)</label>
                        <div class="col-md-6">
                            <input type="text" name="name_en" class="form-control" value="{{ old('name_en', $info->name_en) }}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">Slug</label>
                <div class="col-md-6">
                    <input type="text" name="slug" class="form-control" value="{{ old('slug', $info->slug) }}">
                </div>
            </div>
            <div class="d-flex justify-content-end mt-5">
                <a href="{{ route('digital_media.tags.view') }}" class="btn btn-light me-3">إلغاء</a>
                <button type="submit" class="btn btn-primary">حفظ</button>
            </div>
        </form>
    </div>
</div>
@endsection
