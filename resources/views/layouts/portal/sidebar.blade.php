@php($active = $active_menu ?? '')
<div id="kt_app_sidebar" class="app-sidebar flex-column" data-kt-drawer="true" data-kt-drawer-name="app-sidebar" data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="225px" data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">
    <div class="app-sidebar-logo px-6" id="kt_app_sidebar_logo">
        <a href="{{ route('portal.dashboard') }}">
            <span class="text-white fs-4 fw-bold">{{ __('بوابة المستخدم') }}</span>
        </a>
    </div>
    <div class="app-sidebar-menu overflow-hidden flex-column-fluid">
        <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper hover-scroll-overlay-y my-5" data-kt-scroll="true" data-kt-scroll-activate="true" data-kt-scroll-height="auto">
            <div class="menu menu-column menu-rounded menu-sub-indention px-3" id="kt_app_sidebar_menu" data-kt-menu="true">
                <div class="menu-item">
                    <a class="menu-link {{ $active == 'dashboard' ? 'active' : '' }}" href="{{ route('portal.dashboard') }}">
                        <span class="menu-icon"><i class="ki-duotone ki-element-11 fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
                        <span class="menu-title">{{ __('لوحة التحكم') }}</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a class="menu-link {{ $active == 'notifications' ? 'active' : '' }}" href="{{ route('portal.notifications') }}">
                        <span class="menu-icon"><i class="ki-duotone ki-notification-bing fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
                        <span class="menu-title">{{ __('مركز الإشعارات') }}</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a class="menu-link {{ $active == 'favorites' ? 'active' : '' }}" href="{{ route('portal.favorites') }}">
                        <span class="menu-icon"><i class="ki-duotone ki-heart fs-2"><span class="path1"></span><span class="path2"></span></i></span>
                        <span class="menu-title">{{ __('المفضلة') }}</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a class="menu-link {{ $active == 'saves' ? 'active' : '' }}" href="{{ route('portal.saves') }}">
                        <span class="menu-icon"><i class="ki-duotone ki-bookmark fs-2"><span class="path1"></span><span class="path2"></span></i></span>
                        <span class="menu-title">{{ __('المحفوظات') }}</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a class="menu-link {{ $active == 'comments' ? 'active' : '' }}" href="{{ route('portal.comments') }}">
                        <span class="menu-icon"><i class="ki-duotone ki-message-text-2 fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
                        <span class="menu-title">{{ __('تعليقاتي وردودي') }}</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a class="menu-link {{ $active == 'purchases' ? 'active' : '' }}" href="{{ route('portal.purchases') }}">
                        <span class="menu-icon"><i class="ki-duotone ki-handcart fs-2"></i></span>
                        <span class="menu-title">{{ __('طلبات الشراء') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
