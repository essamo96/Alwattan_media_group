@extends('portal.auth.layout')

@php($submitted = session('membership_submitted'))

@section('title', $submitted ? trans('portal.pending.title') : trans('portal.register.title'))
@section('card_class', 'pa-card--wide')

@section('content')
    @if($submitted)
        <div class="pa-success" role="status">
            <div class="pa-success__mark" aria-hidden="true">
                <svg viewBox="0 0 52 52" width="64" height="64">
                    <circle class="pa-success__circle" cx="26" cy="26" r="23" fill="none"/>
                    <path class="pa-success__tick" fill="none" d="M15 27l7 7 15-16"/>
                </svg>
            </div>

            <span class="pa-badge"><span class="pa-badge__dot" aria-hidden="true"></span>{{ trans('portal.pending.badge') }}</span>

            <h1 class="pa-title">{{ trans('portal.pending.title') }}</h1>
            <p class="pa-subtitle">{{ trans('portal.pending.text', ['name' => $submitted['name'] ?? '']) }}</p>
            @if(!empty($submitted['email']))
                <p class="pa-success__email">
                    {{ trans('portal.pending.email_note') }}
                    <bdi>{{ $submitted['email'] }}</bdi>
                </p>
            @endif

            <ol class="pa-steps">
                <li class="is-done">
                    <span class="pa-steps__dot">@include('portal.auth.partials.icon', ['name' => 'check'])</span>
                    <span class="pa-steps__label">{{ trans('portal.pending.step_submitted') }}</span>
                </li>
                <li class="is-current" aria-current="step">
                    <span class="pa-steps__dot">@include('portal.auth.partials.icon', ['name' => 'clock'])</span>
                    <span class="pa-steps__label">
                        {{ trans('portal.pending.step_review') }}
                        <small>{{ trans('portal.pending.step_review_note') }}</small>
                    </span>
                </li>
                <li>
                    <span class="pa-steps__dot">@include('portal.auth.partials.icon', ['name' => 'mail'])</span>
                    <span class="pa-steps__label">{{ trans('portal.pending.step_access') }}</span>
                </li>
            </ol>

            <div class="pa-actions">
                <a href="{{ url('/' . app()->getLocale()) }}" class="pa-btn pa-btn--primary">
                    @include('portal.auth.partials.icon', ['name' => 'home'])
                    <span>{{ trans('portal.pending.browse') }}</span>
                </a>
                <a href="{{ route('portal.login') }}" class="pa-btn pa-btn--ghost">
                    <span>{{ trans('portal.pending.to_login') }}</span>
                </a>
            </div>
        </div>
    @else
        <header class="pa-head">
            <span class="pa-head__icon">@include('portal.auth.partials.icon', ['name' => 'user-plus'])</span>
            <h1 class="pa-title">{{ trans('portal.register.title') }}</h1>
            <p class="pa-subtitle">{{ trans('portal.register.subtitle') }}</p>
        </header>

        @include('portal.auth.partials.alerts')

        @if($errors->any())
            <div class="pa-alert pa-alert--danger" role="alert">
                @include('portal.auth.partials.icon', ['name' => 'alert'])
                <div class="pa-alert__body">
                    <strong>{{ trans('portal.register.errors_title') }}</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="post" action="{{ route('portal.register') }}" class="pa-form" data-pa-form>
            @csrf

            <div class="pa-field">
                <label class="pa-label" for="name">{{ trans('portal.register.name') }}</label>
                <div class="pa-control {{ $errors->has('name') ? 'is-invalid' : '' }}">
                    @include('portal.auth.partials.icon', ['name' => 'user', 'class' => 'pa-control__icon'])
                    <input id="name" name="name" type="text" class="pa-input" value="{{ old('name') }}"
                           placeholder="{{ trans('portal.register.name_placeholder') }}"
                           autocomplete="name" maxlength="255" required @if(!$errors->any()) autofocus @endif
                           @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                </div>
                @error('name')
                    <p class="pa-error" id="name-error">@include('portal.auth.partials.icon', ['name' => 'alert']){{ $message }}</p>
                @enderror
            </div>

            <div class="pa-field">
                <label class="pa-label" for="email">{{ trans('portal.register.email') }}</label>
                <div class="pa-control {{ $errors->has('email') ? 'is-invalid' : '' }}">
                    @include('portal.auth.partials.icon', ['name' => 'mail', 'class' => 'pa-control__icon'])
                    <input id="email" name="email" type="email" class="pa-input pa-input--ltr" value="{{ old('email') }}"
                           placeholder="name@example.com" autocomplete="email" inputmode="email"
                           autocapitalize="none" spellcheck="false" maxlength="255" required
                           aria-describedby="@error('email')email-error @enderror email-hint"
                           @error('email') aria-invalid="true" @enderror>
                </div>
                @error('email')
                    <p class="pa-error" id="email-error">@include('portal.auth.partials.icon', ['name' => 'alert']){{ $message }}</p>
                @enderror
                <p class="pa-hint" id="email-hint">{{ trans('portal.register.email_hint') }}</p>
            </div>

            <div class="pa-field">
                <label class="pa-label" for="phone">
                    {{ trans('portal.register.phone') }}
                    <span class="pa-label__tag">{{ trans('portal.register.optional') }}</span>
                </label>
                <div class="pa-control {{ $errors->has('phone') ? 'is-invalid' : '' }}">
                    @include('portal.auth.partials.icon', ['name' => 'phone', 'class' => 'pa-control__icon'])
                    <input id="phone" name="phone" type="tel" class="pa-input pa-input--ltr" value="{{ old('phone') }}"
                           placeholder="+970 59 000 0000" autocomplete="tel" inputmode="tel" maxlength="50"
                           @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                </div>
                @error('phone')
                    <p class="pa-error" id="phone-error">@include('portal.auth.partials.icon', ['name' => 'alert']){{ $message }}</p>
                @enderror
            </div>

            <div class="pa-field">
                <label class="pa-label" for="notes">
                    {{ trans('portal.register.notes') }}
                    <span class="pa-label__tag">{{ trans('portal.register.optional') }}</span>
                </label>
                <div class="pa-control pa-control--textarea {{ $errors->has('notes') ? 'is-invalid' : '' }}">
                    @include('portal.auth.partials.icon', ['name' => 'note', 'class' => 'pa-control__icon'])
                    <textarea id="notes" name="notes" class="pa-input" rows="3" maxlength="1000"
                              placeholder="{{ trans('portal.register.notes_placeholder') }}" data-pa-count="notes-count"
                              @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes') }}</textarea>
                </div>
                <div class="pa-field__meta">
                    @error('notes')
                        <p class="pa-error" id="notes-error">@include('portal.auth.partials.icon', ['name' => 'alert']){{ $message }}</p>
                    @enderror
                    <span class="pa-counter" id="notes-count" aria-hidden="true"><bdi>{{ mb_strlen(old('notes', '')) }} / 1000</bdi></span>
                </div>
            </div>

            <button type="submit" class="pa-btn pa-btn--primary pa-btn--block" data-loading-text="{{ trans('portal.register.submitting') }}">
                <span class="pa-btn__spinner" aria-hidden="true"></span>
                <span class="pa-btn__label">{{ trans('portal.register.submit') }}</span>
            </button>
        </form>

        <p class="pa-switch">
            {{ trans('portal.register.have_account') }}
            <a href="{{ route('portal.login') }}">{{ trans('portal.register.login') }}</a>
        </p>
    @endif
@endsection
