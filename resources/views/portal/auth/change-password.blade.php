@extends('layouts.user_portal')

@section('title', __('تغيير كلمة المرور'))
@section('page-title', __('تغيير كلمة المرور'))

@section('content')
@php
    $active_menu = 'password';
    $mustChange = (bool) optional(auth('member')->user())->must_change_password;
@endphp

@if($mustChange)
    <div class="alert pt-alert pt-alert--warn d-flex align-items-start gap-4 mb-6">
        <i class="ki-duotone ki-shield-tick fs-2hx"><span class="path1"></span><span class="path2"></span></i>
        <div>
            <div class="pt-alert__title">{{ __('خطوة أخيرة لتفعيل حسابك') }}</div>
            <div class="pt-alert__text">
                {{ __('أنت تستخدم كلمة مرور مؤقتة. غيّرها الآن للوصول إلى لوحة التحكم والمفضلة والتعليقات وباقي الصفحات — ستُفتح كلها مباشرة بعد الحفظ.') }}
            </div>
        </div>
    </div>
@endif

<div class="card mw-550px">
    <div class="card-body p-8">
        <div class="d-flex align-items-center gap-4 mb-6">
            <span class="pt-stat__icon bg-light-primary"><i class="ki-duotone ki-lock-2 fs-2x text-primary"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
            <div>
                <h3 class="fw-bold text-gray-900 mb-1">{{ __('كلمة مرور جديدة') }}</h3>
                <div class="text-gray-600 fs-6">{{ __('8 أحرف على الأقل، ويُفضّل أن تجمع بين حروف وأرقام.') }}</div>
            </div>
        </div>

        @if($errors->any())
            <div class="alert pt-alert pt-alert--danger d-flex align-items-start gap-3 mb-6">
                <i class="ki-duotone ki-information-5 fs-2x"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                <div class="pt-alert__text">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            </div>
        @endif

        <form method="post" action="{{ route('portal.password.change') }}" id="pt-password-form" novalidate>
            @csrf
            <div class="mb-5">
                <label class="form-label fw-bold fs-6" for="password">{{ __('كلمة المرور الجديدة') }}</label>
                <div class="position-relative">
                    <input type="password" id="password" name="password"
                           class="form-control form-control-lg form-control-solid pt-pass-input {{ $errors->has('password') ? 'is-invalid' : '' }}"
                           required minlength="8" autocomplete="new-password" autofocus>
                    <button type="button" class="btn btn-icon pt-pass-toggle" data-target="password" aria-label="{{ __('إظهار كلمة المرور') }}">
                        <i class="ki-duotone ki-eye fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                    </button>
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label fw-bold fs-6" for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label>
                <div class="position-relative">
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="form-control form-control-lg form-control-solid pt-pass-input" required autocomplete="new-password">
                    <button type="button" class="btn btn-icon pt-pass-toggle" data-target="password_confirmation" aria-label="{{ __('إظهار كلمة المرور') }}">
                        <i class="ki-duotone ki-eye fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                    </button>
                </div>
            </div>
            <div class="fs-7 fw-semibold mb-7 pt-pass-hint" id="pt-pass-hint" aria-live="polite"></div>
            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('حفظ كلمة المرور') }}</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('pt-password-form');
    var p1 = document.getElementById('password');
    var p2 = document.getElementById('password_confirmation');
    var hint = document.getElementById('pt-pass-hint');

    document.querySelectorAll('.pt-pass-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-target'));
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('is-on', show);
        });
    });

    function check() {
        var msg = '', cls = '';
        if (p1.value && p1.value.length < 8) {
            msg = 'كلمة المرور قصيرة: ' + p1.value.length + ' / 8 أحرف';
            cls = 'text-warning';
        } else if (p2.value && p1.value !== p2.value) {
            msg = 'التأكيد غير مطابق';
            cls = 'text-danger';
        } else if (p1.value && p2.value && p1.value === p2.value) {
            msg = '✓ كلمتا المرور متطابقتان';
            cls = 'text-success';
        }
        hint.textContent = msg;
        hint.className = 'fs-7 fw-semibold mb-7 pt-pass-hint ' + cls;
        return p1.value.length >= 8 && p1.value === p2.value;
    }
    p1.addEventListener('input', check);
    p2.addEventListener('input', check);
    form.addEventListener('submit', function (e) {
        if (!check()) {
            e.preventDefault();
            if (!hint.textContent) {
                hint.textContent = 'أدخل كلمة مرور من 8 أحرف على الأقل في الحقلين';
                hint.className = 'fs-7 fw-semibold mb-7 pt-pass-hint text-danger';
            }
            (p1.value.length < 8 ? p1 : p2).focus();
        }
    });
})();
</script>
@endpush
