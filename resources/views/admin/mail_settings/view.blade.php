@extends('layouts.admin')

@section('title', 'إعدادات البريد الإلكتروني')

@section('page-title')
إعدادات البريد الإلكتروني (Gmail SMTP)
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">إعدادات البريد</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">تهيئة SMTP الديناميكي</div></div>
    <div class="card-body">
        @include('admin.layout.error')
        <form method="post" action="">
            @csrf
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">Host</label>
                <div class="col-md-6"><input type="text" name="host" class="form-control" value="{{ old('host', $info->host ?? 'smtp.gmail.com') }}" required></div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">Port</label>
                <div class="col-md-6"><input type="number" name="port" class="form-control" value="{{ old('port', $info->port ?? 587) }}" required></div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">Username (Gmail)</label>
                <div class="col-md-6"><input type="email" name="username" class="form-control" value="{{ old('username', $info->username) }}" required></div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">App Password</label>
                <div class="col-md-6">
                    <input type="password" name="password" class="form-control" placeholder="{{ $info->password ? '•••••••• (اتركه فارغاً للإبقاء)' : 'Gmail App Password' }}">
                    <div class="form-text">يُحفظ مشفراً في قاعدة البيانات</div>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">Encryption</label>
                <div class="col-md-6">
                    <select name="encryption" class="form-select">
                        @foreach(['tls','ssl','null'] as $enc)
                            <option value="{{ $enc }}" {{ old('encryption', $info->encryption ?? 'tls') == $enc ? 'selected' : '' }}>{{ $enc }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">From Address</label>
                <div class="col-md-6"><input type="email" name="from_address" class="form-control" value="{{ old('from_address', $info->from_address) }}" required></div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">From Name</label>
                <div class="col-md-6"><input type="text" name="from_name" class="form-control" value="{{ old('from_name', $info->from_name) }}"></div>
            </div>
            <div class="row mb-5">
                <label class="col-md-3 col-form-label">تفعيل</label>
                <div class="col-md-6">
                    <div class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $info->is_active ?? true) ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-3">
                <button type="button" class="btn btn-light-primary" id="test_mail">إرسال تجريبي</button>
                <button type="submit" class="btn btn-primary">حفظ</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
    $('#test_mail').on('click', function () {
        var email = prompt('بريد الاختبار:', "{{ auth()->user()->email ?? '' }}");
        if (!email) return;
        $.post("{{ route('mail_settings.test') }}", { test_email: email })
            .done(function (data) { toastr[data.status](data.message); });
    });
});
</script>
@endpush
