@extends('layouts.user_portal')

@section('title', __('تغيير كلمة المرور'))
@section('page-title', __('تغيير كلمة المرور'))
@php($active_menu = 'password')

@section('content')
<div class="card mw-550px">
    <div class="card-body p-8">
        <div class="d-flex align-items-center gap-4 mb-6">
            <span class="pt-stat__icon bg-light-primary"><i class="ki-duotone ki-lock-2 fs-2x text-primary"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
            <div>
                <h3 class="fw-bold text-gray-900 mb-1">{{ __('تغيير كلمة المرور') }}</h3>
                <div class="text-muted fs-7">
                    {{ auth('member')->user()->must_change_password ? __('مطلوب تغيير كلمة المرور المؤقتة عند أول دخول.') : __('استخدم 8 أحرف على الأقل.') }}
                </div>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger d-flex align-items-start gap-3">
                <i class="ki-duotone ki-information-5 fs-2 text-danger"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            </div>
        @endif

        <form method="post" action="{{ route('portal.password.change') }}">
            @csrf
            <div class="mb-5">
                <label class="form-label fw-bold" for="password">{{ __('كلمة المرور الجديدة') }}</label>
                <input type="password" id="password" name="password" class="form-control form-control-solid" required minlength="8" autocomplete="new-password">
            </div>
            <div class="mb-7">
                <label class="form-label fw-bold" for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control form-control-solid" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary w-100">{{ __('حفظ كلمة المرور') }}</button>
        </form>
    </div>
</div>
@endsection
