@extends('portal.auth.layout')

@section('title', trans('portal.login.title'))

@section('content')
    <header class="pa-head">
        <span class="pa-head__icon">@include('portal.auth.partials.icon', ['name' => 'login', 'class' => 'pa-icon--dir'])</span>
        <h1 class="pa-title">{{ trans('portal.login.title') }}</h1>
        <p class="pa-subtitle">{{ trans('portal.login.subtitle') }}</p>
    </header>

    @include('portal.auth.partials.alerts')

    <form method="post" action="{{ route('portal.login') }}" class="pa-form" data-pa-form>
        @csrf

        <div class="pa-field">
            <label class="pa-label" for="username">{{ trans('portal.login.username') }}</label>
            <div class="pa-control {{ $errors->has('username') ? 'is-invalid' : '' }}">
                @include('portal.auth.partials.icon', ['name' => 'user', 'class' => 'pa-control__icon'])
                <input id="username" name="username" type="text" class="pa-input pa-input--ltr"
                       value="{{ old('username') }}" placeholder="{{ trans('portal.login.username_placeholder') }}"
                       autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required
                       @if(!old('username')) autofocus @endif
                       @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
            </div>
            @error('username')
                <p class="pa-error" id="username-error">@include('portal.auth.partials.icon', ['name' => 'alert']){{ $message }}</p>
            @enderror
        </div>

        <div class="pa-field">
            <label class="pa-label" for="password">{{ trans('portal.login.password') }}</label>
            <div class="pa-control pa-control--action {{ $errors->has('password') ? 'is-invalid' : '' }}">
                @include('portal.auth.partials.icon', ['name' => 'lock', 'class' => 'pa-control__icon'])
                <input id="password" name="password" type="password" class="pa-input pa-input--ltr"
                       autocomplete="current-password" required data-pa-caps-watch="caps-hint"
                       @if(old('username')) autofocus @endif
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" class="pa-control__action" data-pa-toggle-password="password"
                        aria-controls="password" aria-pressed="false"
                        aria-label="{{ trans('portal.login.show_password') }}"
                        data-label-show="{{ trans('portal.login.show_password') }}"
                        data-label-hide="{{ trans('portal.login.hide_password') }}">
                    @include('portal.auth.partials.icon', ['name' => 'eye', 'class' => 'pa-eye'])
                    @include('portal.auth.partials.icon', ['name' => 'eye-off', 'class' => 'pa-eye-off'])
                </button>
            </div>
            <p class="pa-hint pa-hint--warn" id="caps-hint" hidden>
                @include('portal.auth.partials.icon', ['name' => 'alert']){{ trans('portal.login.caps_lock') }}
            </p>
            @error('password')
                <p class="pa-error" id="password-error">@include('portal.auth.partials.icon', ['name' => 'alert']){{ $message }}</p>
            @enderror
        </div>

        <label class="pa-check">
            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
            <span class="pa-check__box">@include('portal.auth.partials.icon', ['name' => 'check'])</span>
            <span>{{ trans('portal.login.remember') }}</span>
        </label>

        <button type="submit" class="pa-btn pa-btn--primary pa-btn--block" data-loading-text="{{ trans('portal.login.submitting') }}">
            <span class="pa-btn__spinner" aria-hidden="true"></span>
            <span class="pa-btn__label">{{ trans('portal.login.submit') }}</span>
        </button>
    </form>

    <div class="pa-divider"><span>{{ trans('portal.login.no_account') }}</span></div>

    <a href="{{ route('portal.register') }}" class="pa-btn pa-btn--ghost pa-btn--block">
        @include('portal.auth.partials.icon', ['name' => 'user-plus'])
        <span>{{ trans('portal.login.request_membership') }}</span>
    </a>

    <p class="pa-note">
        @include('portal.auth.partials.icon', ['name' => 'info'])
        <span>{{ trans('portal.login.credentials_hint') }}</span>
    </p>
@endsection
