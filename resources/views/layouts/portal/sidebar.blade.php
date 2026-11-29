@php
    $active = $active_menu ?? '';
    $isRtl = in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']);
    $sbMember = auth('member')->user();
    $sbUnread = $sbMember ? $sbMember->unreadNotifications()->count() : 0;
    // until the temporary password is changed, every other page redirects to the password form
    $sbLocked = $sbMember && $sbMember->must_change_password;
    $groups = [
        __('الرئيسية') => [
            ['key' => 'dashboard', 'route' => 'portal.dashboard', 'label' => __('لوحة التحكم'), 'icon' => 'ki-element-11', 'paths' => 4],
            ['key' => 'notifications', 'route' => 'portal.notifications', 'label' => __('مركز الإشعارات'), 'icon' => 'ki-notification-bing', 'paths' => 3, 'badge' => $sbUnread],
        ],
        __('محتواي') => [
            ['key' => 'favorites', 'route' => 'portal.favorites', 'label' => __('المفضلة'), 'icon' => 'ki-heart', 'paths' => 2],
            ['key' => 'saves', 'route' => 'portal.saves', 'label' => __('المحفوظات'), 'icon' => 'ki-bookmark', 'paths' => 2],
            ['key' => 'comments', 'route' => 'portal.comments', 'label' => __('تعليقاتي وردودي'), 'icon' => 'ki-message-text-2', 'paths' => 3],
            ['key' => 'purchases', 'route' => 'portal.purchases', 'label' => __('طلبات الشراء'), 'icon' => 'ki-handcart', 'paths' => 0],
        ],
        __('الحساب') => [
            ['key' => 'password', 'route' => 'portal.password.change', 'label' => __('تغيير كلمة المرور'), 'icon' => 'ki-lock-2', 'paths' => 5],
        ],
    ];
@endphp
{{-- Drawer must open from the reading edge: "end" is the right side in this LTR-built Metronic --}}
<div id="kt_app_sidebar" class="app-sidebar flex-column pt-sidebar" data-kt-drawer="true" data-kt-drawer-name="app-sidebar" data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="260px" data-kt-drawer-direction="{{ $isRtl ? 'end' : 'start' }}" data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">
    <div class="app-sidebar-logo pt-sidebar__logo" id="kt_app_sidebar_logo">
        <a href="{{ route('portal.dashboard') }}" class="d-flex align-items-center gap-3">
            <img src="{{ asset('assets/front/images/mediagrope.png') }}" alt="" class="pt-sidebar__mark">
            <span class="d-flex flex-column">
                <span class="pt-sidebar__brand">{{ __('مجموعة الوطن الإعلامية') }}</span>
                <span class="pt-sidebar__sub">{{ __('بوابة الأعضاء') }}</span>
            </span>
        </a>
    </div>

    <div class="app-sidebar-menu overflow-hidden flex-column-fluid">
        <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper hover-scroll-overlay-y my-5" data-kt-scroll="true" data-kt-scroll-activate="true" data-kt-scroll-height="auto" data-kt-scroll-dependencies="#kt_app_sidebar_logo, #kt_app_sidebar_footer" data-kt-scroll-wrappers="#kt_app_sidebar_menu" data-kt-scroll-offset="5px">
            <div class="menu menu-column menu-rounded menu-sub-indention px-3" id="kt_app_sidebar_menu" data-kt-menu="true">
                @foreach($groups as $heading => $items)
                    <div class="menu-item pt-5">
                        <div class="menu-content"><span class="pt-sidebar__heading">{{ $heading }}</span></div>
                    </div>
                    @foreach($items as $it)
                        @php
                            $itLocked = $sbLocked && $it['key'] !== 'password';
                        @endphp
                        <div class="menu-item">
                            <a class="menu-link {{ $active === $it['key'] ? 'active' : '' }} {{ $itLocked ? 'is-locked' : '' }}"
                               href="{{ $itLocked ? route('portal.password.change') : route($it['route']) }}"
                               @if($itLocked) title="{{ __('غيّر كلمة المرور أولاً') }}" aria-disabled="true" @endif>
                                <span class="menu-icon">
                                    <i class="ki-duotone {{ $it['icon'] }} fs-2">@for($i = 1; $i <= $it['paths']; $i++)<span class="path{{ $i }}"></span>@endfor</i>
                                </span>
                                <span class="menu-title">{{ $it['label'] }}</span>
                                @if($itLocked)
                                    <span class="menu-badge"><i class="ki-duotone ki-lock fs-5 pt-sidebar__lock"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
                                @elseif(!empty($it['badge']))
                                    <span class="menu-badge"><span class="badge badge-circle pt-sidebar__badge js-member-unread">{{ $it['badge'] > 99 ? '99+' : $it['badge'] }}</span></span>
                                @endif
                            </a>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>

    <div class="app-sidebar-footer flex-column-auto pt-sidebar__footer px-6 pb-6" id="kt_app_sidebar_footer">
        <a href="{{ url('/' . app()->getLocale() . '/digital-media') }}" class="btn pt-sidebar__cta w-100 mb-3">
            <i class="ki-duotone ki-youtube fs-2"><span class="path1"></span><span class="path2"></span></i>
            {{ __('تصفح الإعلام الرقمي') }}
        </a>
        <a href="{{ route('portal.logout') }}" class="btn pt-sidebar__logout w-100">
            <i class="ki-duotone ki-exit-right fs-2"><span class="path1"></span><span class="path2"></span></i>
            {{ __('تسجيل الخروج') }}
        </a>
    </div>
</div>
