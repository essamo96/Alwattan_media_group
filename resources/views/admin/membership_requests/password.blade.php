@extends('layouts.admin')

@section('title', 'كلمة مرور العضو')

@section('page-title')
طلبات العضوية
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted"><a href="{{ route('membership_requests.view') }}" class="text-muted text-hover-primary">طلبات العضوية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">{{ $info->name }}</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="card-title">تغيير كلمة المرور</div>
    </div>
    <div class="card-body">
        @include('admin.layout.error')
        <form method="post" action="{{ route('membership_requests.password', ['id' => rawurlencode(Crypt::encrypt($info->id))]) }}">
            @csrf
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">الاسم</label>
                <div class="col-md-6">
                    <input type="text" class="form-control" value="{{ $info->name }}" readonly>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">اسم المستخدم</label>
                <div class="col-md-6">
                    <input type="text" class="form-control" dir="ltr" value="{{ $info->username ?: 'سيُنشأ عند الحفظ إن كان فارغاً' }}" readonly>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="password">كلمة المرور الدائمة</label>
                <div class="col-md-6">
                    <input type="password" name="password" id="password" class="form-control" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="password_confirmation">تأكيد كلمة المرور</label>
                <div class="col-md-6">
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6 offset-md-3">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="send_email" value="1" checked>
                        <span class="form-check-label">إرسال اسم المستخدم وكلمة المرور إلى بريد العضو</span>
                    </label>
                    <div class="form-text">كلمة المرور تبقى صالحة للدخول ولا يُطلب من العضو تغييرها. يُفعَّل الحساب إن لم يكن مقبولاً.</div>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-5">
                <a href="{{ route('membership_requests.view') }}" class="btn btn-light me-3">إلغاء</a>
                <button type="submit" class="btn btn-primary">حفظ كلمة المرور</button>
            </div>
        </form>
    </div>
</div>
@endsection
