@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $homeUrl = url('/' . $locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#213478">
    <title>@yield('title') · {{ trans('portal.brand') }}</title>
    <link rel="icon" href="{{ asset('assets/front/images/mediagrope.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset_v('assets/portal/css/portal-auth.css') }}">
</head>
<body class="pa-body">
<div class="pa-shell">
    <aside class="pa-brand">
        <div class="pa-brand__decor" aria-hidden="true"></div>

        <a class="pa-brand__logo" href="{{ $homeUrl }}">
            <img src="{{ asset('assets/front/images/mediagrope.png') }}" alt="" width="54" height="44">
            <span>{{ trans('portal.brand') }}</span>
        </a>

        <div class="pa-brand__body">
            <span class="pa-eyebrow">{{ trans('portal.panel.eyebrow') }}</span>
            <h2 class="pa-brand__title">{{ trans('portal.panel.title') }}</h2>
            <p class="pa-brand__text">{{ trans('portal.panel.text') }}</p>
            <ul class="pa-points">
                <li>
                    <span class="pa-points__icon">@include('portal.auth.partials.icon', ['name' => 'heart'])</span>
                    {{ trans('portal.panel.point_save') }}
                </li>
                <li>
                    <span class="pa-points__icon">@include('portal.auth.partials.icon', ['name' => 'message'])</span>
                    {{ trans('portal.panel.point_engage') }}
                </li>
                <li>
                    <span class="pa-points__icon">@include('portal.auth.partials.icon', ['name' => 'bag'])</span>
                    {{ trans('portal.panel.point_purchase') }}
                </li>
            </ul>
        </div>

        <p class="pa-brand__foot">&copy; {{ date('Y') }} {{ trans('portal.brand') }} — {{ trans('portal.rights') }}</p>
    </aside>

    <main class="pa-main">
        <div class="pa-topbar">
            <a class="pa-back" href="{{ $homeUrl }}">
                @include('portal.auth.partials.icon', ['name' => 'arrow-back', 'class' => 'pa-icon--dir'])
                <span>{{ trans('portal.back_home') }}</span>
            </a>

            <nav class="pa-lang" aria-label="{{ trans('portal.switch_language') }}">
                @include('portal.auth.partials.icon', ['name' => 'globe'])
                <a href="{{ request()->fullUrlWithQuery(['lang' => 'ar']) }}" hreflang="ar" lang="ar"
                   class="{{ $locale === 'ar' ? 'is-active' : '' }}" @if($locale === 'ar') aria-current="true" @endif>عربي</a>
                <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}" hreflang="en" lang="en"
                   class="{{ $locale === 'en' ? 'is-active' : '' }}" @if($locale === 'en') aria-current="true" @endif>EN</a>
            </nav>
        </div>

        <div class="pa-content">
            <div class="pa-card @yield('card_class')">
                @yield('content')
            </div>
        </div>
    </main>
</div>
<script src="{{ asset_v('assets/portal/js/portal-auth.js') }}" defer></script>
</body>
</html>
