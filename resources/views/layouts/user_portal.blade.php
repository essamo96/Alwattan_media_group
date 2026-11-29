<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), ['ar','he','fa','ur']) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <title>@yield('title', __('بوابة الأعضاء')) — {{ __('مجموعة الوطن الإعلامية') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="color-scheme" content="light dark" />
    <link rel="shortcut icon" href="{{ asset('assets/front/images/mediagrope.png') }}" type="image/png" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    @if(in_array(app()->getLocale(), ['ar','he','fa','ur']))
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" />
    @endif
    <link href="{{ asset('assets/metronic/plugins/global/plugins.bundle.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/metronic/css/style.bundle.css') }}?v={{ @filemtime(public_path('assets/metronic/css/style.bundle.css')) }}" rel="stylesheet" />
    @if(in_array(app()->getLocale(), ['ar','he','fa','ur']))
    <link href="{{ asset('assets/metronic/css/rtl-overrides.css') }}?v={{ @filemtime(public_path('assets/metronic/css/rtl-overrides.css')) }}" rel="stylesheet" />
    @endif
    <link href="{{ asset_v('assets/css/portal-realtime.css') }}" rel="stylesheet" />
    <link href="{{ asset_v('assets/css/portal-theme.css') }}" rel="stylesheet" />
    @stack('styles')
</head>
<body id="kt_app_body" data-kt-app-layout="dark-sidebar" data-kt-app-header-fixed="true" data-kt-app-sidebar-enabled="true" data-kt-app-sidebar-fixed="true" data-kt-app-sidebar-push-header="true" data-kt-app-toolbar-enabled="true" class="app-default">
<script>
    var defaultThemeMode = "light";
    var themeMode = localStorage.getItem("data-bs-theme") || defaultThemeMode;
    if (themeMode === "system") {
        themeMode = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
    }
    document.documentElement.setAttribute("data-bs-theme", themeMode);
    document.documentElement.style.colorScheme = themeMode;
</script>

<div class="d-flex flex-column flex-root app-root" id="kt_app_root">
    <div class="app-page flex-column flex-column-fluid" id="kt_app_page">
        @include('layouts.portal.header')
        <div class="app-wrapper flex-column flex-row-fluid" id="kt_app_wrapper">
            @include('layouts.portal.sidebar')
            <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
                <div class="d-flex flex-column flex-column-fluid">
                    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
                        <div class="app-container container-fluid d-flex flex-stack">
                            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                                <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">@yield('page-title')</h1>
                            </div>
                        </div>
                    </div>
                    <div id="kt_app_content" class="app-content flex-column-fluid">
                        <div class="app-container container-fluid">
                            @if(session('success'))
                                <div class="alert alert-success">{{ session('success') }}</div>
                            @endif
                            @if(session('danger'))
                                <div class="alert alert-danger">{{ session('danger') }}</div>
                            @endif
                            @yield('content')
                        </div>
                    </div>
                </div>
                <div class="app-footer py-4 d-flex flex-lg-column" id="kt_app_footer">
                    <div class="app-container container-fluid d-flex flex-column flex-md-row align-items-center justify-content-between">
                        <div class="text-dark order-2 order-md-1">
                            <span class="text-muted fw-semibold me-1">{{ date('Y') }}&copy;</span>
                            <span class="text-gray-800">{{ __('مجموعة الوطن الإعلامية') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset_v('assets/metronic/plugins/global/plugins.bundle.js') }}"></script>
<script src="{{ asset_v('assets/metronic/js/scripts.bundle.js') }}"></script>
@include('portal.partials.realtime-scripts')
@stack('scripts')
</body>
</html>
