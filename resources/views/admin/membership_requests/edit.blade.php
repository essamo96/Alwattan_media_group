@extends('layouts.admin')

@section('title', 'تعديل بيانات العضو')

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
        <div class="card-title">تعديل بيانات العضوية</div>
    </div>
    <div class="card-body">
        @include('admin.layout.error')
        <form method="post" action="{{ route('membership_requests.edit', ['id' => rawurlencode(Crypt::encrypt($info->id))]) }}">
            @csrf
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="name">الاسم</label>
                <div class="col-md-6">
                    <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $info->name) }}" required>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="email">البريد الإلكتروني</label>
                <div class="col-md-6">
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $info->email) }}" required>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="phone">الجوال</label>
                <div class="col-md-6">
                    <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone', $info->phone) }}">
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="username">اسم المستخدم</label>
                <div class="col-md-6">
                    <input type="text" name="username" id="username" class="form-control" dir="ltr" value="{{ old('username', $info->username) }}" placeholder="يُنشأ تلقائياً عند الموافقة إن تُرك فارغاً">
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="membership_status">حالة العضوية</label>
                <div class="col-md-6">
                    <select name="membership_status" id="membership_status" class="form-select">
                        @foreach(['pending' => 'قيد المراجعة', 'approved' => 'مقبول', 'rejected' => 'مرفوض'] as $value => $label)
                            <option value="{{ $value }}" {{ old('membership_status', $info->membership_status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">عند قبول عضو بلا كلمة مرور، تُنشأ كلمة مرور دائمة وتظهر لك مرة واحدة وتُرسل إلى بريده.</div>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="rejection_reason">سبب الرفض</label>
                <div class="col-md-6">
                    <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3">{{ old('rejection_reason', $info->rejection_reason) }}</textarea>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label" for="notes">ملاحظات</label>
                <div class="col-md-6">
                    <textarea name="notes" id="notes" class="form-control" rows="3">{{ old('notes', $info->notes) }}</textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-5">
                <a href="{{ route('membership_requests.view') }}" class="btn btn-light me-3">إلغاء</a>
                <a href="{{ route('membership_requests.password', ['id' => rawurlencode(Crypt::encrypt($info->id))]) }}" class="btn btn-light-primary me-3">تغيير كلمة المرور</a>
                <button type="submit" class="btn btn-primary">حفظ</button>
            </div>
        </form>
    </div>
</div>
@endsection
