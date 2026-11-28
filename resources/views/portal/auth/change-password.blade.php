@extends('layouts.user_portal')

@section('title', __('تغيير كلمة المرور'))
@section('page-title', __('تغيير كلمة المرور'))

@section('content')
<div class="card mw-500px">
    <div class="card-body">
        <p class="text-muted">{{ __('مطلوب تغيير كلمة المرور عند أول دخول.') }}</p>
        <form method="post" action="{{ route('portal.password.change') }}">
            @csrf
            <div class="mb-5">
                <label class="form-label">{{ __('كلمة المرور الجديدة') }}</label>
                <input type="password" name="password" class="form-control" required minlength="8">
            </div>
            <div class="mb-5">
                <label class="form-label">{{ __('تأكيد كلمة المرور') }}</label>
                <input type="password" name="password_confirmation" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('حفظ') }}</button>
        </form>
    </div>
</div>
@endsection
