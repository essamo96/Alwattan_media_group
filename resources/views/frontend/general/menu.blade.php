<!-- header begin -->
<header class="transparent">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <!-- logo begin -->
                <div id="logo">
                    <a href="{{ url('/')}}">
                        <img class="logo" src="{{ asset('assets/front/images/mediagrope.png') }}" alt="Media Group">
                    </a>
                </div>
                <!-- logo close -->

                <!-- small button begin -->
                <span id="menu-btn"></span>
                <!-- small button close -->

                <div class="header-extra">
                    <div class="v-center">
                        <span id="b-menu">
                            <span></span>
                            <span></span>
                            <span></span>
                        </span>
                    </div>
                </div>

                <!-- mainmenu begin -->
                <ul id="mainmenu" class="ms-2">
                    @if(isset($site_menus) && count($site_menus) > 0)
                        @foreach($site_menus as $site_menu)
                            <?php
                            $has_children = isset($site_menu->children) && count($site_menu->children) > 0;

                            $build_url = function ($menu) use ($active_menu) {
                                $menu_url = $menu->url;
                                if (empty($menu_url) || $menu_url === '#') {
                                    return 'javascript:void(0)';
                                }
                                if (strpos($menu_url, '#') === 0) {
                                    // قسم داخل الصفحة الرئيسية
                                    return ($active_menu != 'home' ? url('/') . '/' : '') . $menu_url;
                                }
                                if (!preg_match('#^(https?:)?//#i', $menu_url) && strpos($menu_url, 'mailto:') !== 0 && strpos($menu_url, 'tel:') !== 0) {
                                    return url($menu_url);
                                }
                                return $menu_url;
                            };
                            // اسم العنصر من قاعدة البيانات؛ عنصر قسم الأخبار كان اسمه الافتراضي «مقالات/Blog»، فنعرضه
                            // «الأخبار/News» حتى على سيرفر لم تُحدَّث قاعدته (النشر لا يشغّل migrate). أي اسم آخر يضعه
                            // الأدمن من لوحة القوائم يُعرض كما هو.
                            $build_title = function ($menu) {
                                $title = (trans('site.lang') == 'en' && !empty($menu->name_en)) ? $menu->name_en : $menu->name_ar;
                                if ($menu->url === '#section-schedule' && in_array(trim($title), ['مقالات', 'المقالات', 'Blog', 'Articles'], true)) {
                                    return trans('site.blog');
                                }
                                return $title;
                            };
                            $menu_url = $build_url($site_menu);
                            $menu_title = $build_title($site_menu);
                            ?>
                            <li class="mainmenu-item {{ $has_children ? 'has-children' : '' }}">
                                <a href="{{ $menu_url }}" target="{{ $site_menu->target ?: '_self' }}">
                                    @if(!empty($site_menu->image))
                                        <img src="{{ asset('uploads/menus/'.$site_menu->image) }}" alt="{{ $menu_title }}" class="menu-logo" style="height: 22px;width: auto;vertical-align: middle;margin-inline-end: 6px;">
                                    @elseif(!empty($site_menu->icon))
                                        <i class="{{ $site_menu->icon }}" style="margin-inline-end: 6px;"></i>
                                    @endif
                                    {{ $menu_title }}<span></span>
                                </a>
                                @if($has_children)
                                <ul>
                                    @foreach($site_menu->children as $child_menu)
                                        <?php
                                        $child_url = $build_url($child_menu);
                                        $child_title = $build_title($child_menu);
                                        ?>
                                        <li>
                                            <a href="{{ $child_url }}" target="{{ $child_menu->target ?: '_self' }}">
                                                @if(!empty($child_menu->image))
                                                    <img src="{{ asset('uploads/menus/'.$child_menu->image) }}" alt="{{ $child_title }}" class="menu-logo" style="height: 18px;width: auto;vertical-align: middle;margin-inline-end: 6px;">
                                                @elseif(!empty($child_menu->icon))
                                                    <i class="{{ $child_menu->icon }}" style="margin-inline-end: 6px;"></i>
                                                @endif
                                                {{ $child_title }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                                @endif
                            </li>
                        @endforeach
                    @else
                        <li class="mainmenu-item"><a href="<?= $active_menu != 'home' ? url('/') . '/' : '' ?>#section-hero">@lang('site.home')<span></span></a></li>
                        <li class="mainmenu-item"><a href="<?= $active_menu != 'home' ? url('/') . '/' : '' ?>#section-about">@lang('site.about-us')<span></span></a></li>
                        <li class="mainmenu-item"><a href="<?= $active_menu != 'home' ? url('/') . '/' : '' ?>#section-services">@lang('site.our-services')<span></span></a></li>
                        <li class="mainmenu-item"><a href="<?= $active_menu != 'home' ? url('/') . '/' : '' ?>#section-schedule">@lang('site.blog')<span></span></a></li>
                        <li class="mainmenu-item"><a href="{{ route('digital_media.public') }}">@lang('site.digital_media')<span></span></a></li>
                        <li class="mainmenu-item"><a href="<?= $active_menu != 'home' ? url('/') . '/' : '' ?>#section-partners">@lang('site.partners')<span></span></a></li>
                        <li class="mainmenu-item"><a href="<?= $active_menu != 'home' ? url('/') . '/' : '' ?>#section-contact">@lang('site.contact')<span></span></a></li>
                    @endif

                    <!-- overflow "show more" item, populated by JS when the menu doesn't fit on one line -->
                    <li id="menu-more-item" class="has-children" style="display:none;">
                        <a href="javascript:void(0)">{{ trans('site.lang') == 'ar' ? 'المزيد' : 'More' }}<span></span></a>
                        <ul id="menu-more-list"></ul>
                    </li>
                    <?php if (trans('site.lang') == 'ar') { ?>
                        <li class="menu-lang"><a hreflang="en" title="English" href="{{ LaravelLocalization::getLocalizedURL('en') }}">En<span></span></a></li>
                    <?php } else { ?>
                        <li class="menu-lang"><a hreflang="ar" title="Arabic" href="{{ LaravelLocalization::getLocalizedURL('ar') }}">AR<span></span></a></li>
                    <?php } ?>

                    {{-- Member auth. Deliberately not a .mainmenu-item: nav-priority.js must never fold it into «More». --}}
                    @php($portalMember = auth('member')->user())
                    @if($portalMember)
                        @php($portalUnread = $portalMember->isApproved() ? $portalMember->unreadNotifications()->count() : 0)
                        <li class="has-children menu-auth menu-auth--member">
                            <a href="{{ route('portal.dashboard') }}" class="menu-auth__profile" title="@lang('site.my_portal')">
                                <i class="menu-auth__avatar" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor" focusable="false"><circle cx="12" cy="7.45" r="4.2"/><path d="M3.8 19.65c.9-3.9 4.2-6.4 8.2-6.4s7.3 2.5 8.2 6.4c.1.6-.3 1.1-.9 1.1H4.7c-.6 0-1-.5-.9-1.1z"/></svg><b class="menu-auth__unread js-member-unread{{ $portalUnread > 0 ? '' : ' d-none' }}">{{ $portalUnread > 99 ? '99+' : $portalUnread }}</b></i>
                                <bdi class="menu-auth__name">{{ \Illuminate\Support\Str::before(trim($portalMember->name), ' ') ?: $portalMember->name }}</bdi>
                                <span></span>
                            </a>
                            <ul>
                                <li class="menu-auth__meta" aria-hidden="true">
                                    <strong>{{ $portalMember->name }}</strong>
                                    <small>{{ $portalMember->email }}</small>
                                </li>
                                <li><a href="{{ route('portal.dashboard') }}"><i class="fa fa-th-large" aria-hidden="true"></i>@lang('site.my_portal')</a></li>
                                <li><a href="{{ route('portal.favorites') }}"><i class="fa fa-heart-o" aria-hidden="true"></i>@lang('site.my_favorites')</a></li>
                                <li><a href="{{ route('portal.notifications') }}"><i class="fa fa-bell-o" aria-hidden="true"></i>@lang('site.notifications')<b class="menu-auth__count js-member-unread{{ $portalUnread > 0 ? '' : ' d-none' }}">{{ $portalUnread > 99 ? '99+' : $portalUnread }}</b></a></li>
                                <li><a href="{{ route('portal.saves') }}"><i class="fa fa-bookmark-o" aria-hidden="true"></i>@lang('site.my_saves')</a></li>
                                <li class="menu-auth__logout"><a href="{{ route('portal.logout') }}"><i class="fa fa-sign-out" aria-hidden="true"></i>@lang('site.logout')</a></li>
                            </ul>
                        </li>
                    @else
                        <li class="menu-auth menu-auth--guest">
                            <a href="{{ route('portal.login') }}" class="menu-auth__btn menu-auth__btn--ghost" title="@lang('site.login')">
                                <i class="fa fa-sign-in" aria-hidden="true"></i><em class="menu-auth__label">@lang('site.login')</em>
                            </a>
                            <a href="{{ route('portal.register') }}" class="menu-auth__btn menu-auth__btn--primary">
                                <em class="menu-auth__label">@lang('site.join_now')</em>
                            </a>
                        </li>
                    @endif
                </ul>
                <!-- mainmenu close -->
            </div>
        </div>
    </div>
</header>
<!-- header close -->