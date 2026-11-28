<div id="kt_app_header" class="app-header">
    <div class="app-container container-fluid d-flex align-items-stretch justify-content-between">
        <div class="d-flex align-items-center d-lg-none ms-n3 me-1">
            <div class="btn btn-icon btn-active-color-primary w-35px h-35px" id="kt_app_sidebar_mobile_toggle">
                <i class="ki-duotone ki-abstract-14 fs-2"><span class="path1"></span><span class="path2"></span></i>
            </div>
        </div>
        <div class="d-flex align-items-center flex-grow-1 flex-lg-grow-0">
            <a href="{{ route('portal.dashboard') }}" class="d-lg-none">
                <img alt="Logo" src="{{ asset('assets/metronic/media/logos/default-small.svg') }}" class="h-30px" />
            </a>
        </div>
        <div class="d-flex align-items-stretch justify-content-between flex-lg-grow-1">
            <div class="app-header-menu"></div>
            <div class="app-navbar flex-shrink-0">
                {{-- Language --}}
                <div class="app-navbar-item ms-1 ms-md-3">
                    <a href="{{ url('switchTo=' . (app()->getLocale() === 'ar' ? 'en' : 'ar')) }}" class="btn btn-icon btn-custom btn-icon-muted btn-active-icon-primary w-35px h-35px">
                        <span class="fs-7 fw-bold">{{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}</span>
                    </a>
                </div>
                {{-- Theme --}}
                <div class="app-navbar-item ms-1 ms-md-3">
                    <a href="#" class="btn btn-icon btn-custom btn-icon-muted btn-active-icon-primary w-35px h-35px" data-kt-menu-trigger="{default:'click'}" data-kt-menu-placement="bottom-end" id="portal_theme_toggle">
                        <i class="ki-duotone ki-night-day theme-light-show fs-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span><span class="path6"></span><span class="path7"></span><span class="path8"></span><span class="path9"></span><span class="path10"></span></i>
                        <i class="ki-duotone ki-moon theme-dark-show fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </a>
                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-fit py-4 w-150px" data-kt-menu="true">
                        <div class="menu-item px-3">
                            <a href="#" class="menu-link px-3" data-kt-element="mode" data-kt-value="light">{{ __('فاتح') }}</a>
                        </div>
                        <div class="menu-item px-3">
                            <a href="#" class="menu-link px-3" data-kt-element="mode" data-kt-value="dark">{{ __('داكن') }}</a>
                        </div>
                    </div>
                </div>
                {{-- Notifications bell (live dropdown) --}}
                @php
                    $pnMember = auth('member')->user();
                    $pnUnread = $pnMember ? $pnMember->unreadNotifications()->count() : 0;
                    $pnLatest = $pnMember ? $pnMember->notifications()->take(6)->get() : collect();
                @endphp
                <div class="app-navbar-item ms-1 ms-md-3">
                    <div class="btn btn-icon btn-custom btn-icon-muted btn-active-icon-primary w-35px h-35px position-relative"
                         data-kt-menu-trigger="{default: 'click'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end" title="{{ __('الإشعارات') }}">
                        <i class="ki-duotone ki-notification-bing fs-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        <span id="portal_notif_badge" class="pn-badge js-member-unread{{ $pnUnread > 0 ? '' : ' d-none' }}">{{ $pnUnread > 99 ? '99+' : $pnUnread }}</span>
                    </div>
                    <div class="menu menu-sub menu-sub-dropdown menu-column w-325px w-lg-375px pn-menu" data-kt-menu="true">
                        <div class="pn-menu__head">
                            <div>
                                <h3 class="pn-menu__title">{{ __('الإشعارات') }}</h3>
                                <span class="pn-menu__sub"><span class="js-member-unread-text">{{ $pnUnread }}</span> {{ __('غير مقروءة') }}</span>
                            </div>
                            <button type="button" class="pn-menu__read" data-pn-read-all data-url="{{ route('portal.notifications.read_all') }}">{{ __('تعليم الكل كمقروء') }}</button>
                        </div>
                        <div class="pn-list scroll-y mh-350px" id="portal_notif_list">
                            @foreach($pnLatest as $n)
                                @include('portal.partials.notification-item', ['n' => $n, 'compact' => true])
                            @endforeach
                            <div class="pn-empty{{ $pnLatest->count() ? ' d-none' : '' }}" id="portal_notif_empty">
                                <i class="ki-duotone ki-notification-bing fs-3x text-gray-300 mb-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                {{ __('لا توجد إشعارات بعد') }}
                            </div>
                        </div>
                        <div class="pn-menu__foot">
                            <a href="{{ route('portal.notifications') }}" class="btn btn-sm btn-light-primary w-100">{{ __('مركز الإشعارات') }}</a>
                        </div>
                    </div>
                </div>
                {{-- User --}}
                <div class="app-navbar-item ms-1 ms-md-3" data-kt-menu-trigger="{default: 'click'}" data-kt-menu-placement="bottom-end">
                    <div class="cursor-pointer symbol symbol-35px symbol-md-40px">
                        <span class="symbol-label bg-light-primary text-primary fw-bold">{{ mb_substr(auth('member')->user()->name ?? 'U', 0, 1) }}</span>
                    </div>
                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 w-200px py-4" data-kt-menu="true">
                        <div class="menu-item px-3">
                            <div class="menu-content d-flex align-items-center px-3">
                                <div>
                                    <div class="fw-bold">{{ auth('member')->user()->name ?? '' }}</div>
                                    <div class="text-muted fs-8">{{ auth('member')->user()->username ?? '' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="separator my-2"></div>
                        <div class="menu-item px-5">
                            <a href="{{ route('portal.password.change') }}" class="menu-link px-5">{{ __('تغيير كلمة المرور') }}</a>
                        </div>
                        <div class="menu-item px-5">
                            <a href="{{ route('portal.logout') }}" class="menu-link px-5">{{ __('تسجيل الخروج') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('click', function (e) {
    var mode = e.target.closest('[data-kt-element="mode"]');
    if (!mode) return;
    e.preventDefault();
    var val = mode.getAttribute('data-kt-value');
    localStorage.setItem('data-bs-theme', val);
    document.documentElement.setAttribute('data-bs-theme', val);
    document.documentElement.style.colorScheme = val;
});
</script>
