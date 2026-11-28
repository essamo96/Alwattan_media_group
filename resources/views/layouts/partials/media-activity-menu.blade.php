@php
    $maCounts = $media_activity_counts ?? ['total' => 0, 'comments' => 0, 'favorites' => 0, 'saves' => 0, 'likes' => 0];
    $maItems = $latest_media_activities ?? [];
    $maTabs = [
        'all' => 'الكل',
        'comments' => 'التعليقات',
        'favorites' => 'المفضلة',
        'saves' => 'المحفوظات',
        'likes' => 'الإعجابات',
    ];
@endphp
<div class="app-navbar-item ms-1 ms-md-3">
    <div class="btn btn-icon btn-custom btn-icon-muted btn-active-icon-primary w-35px h-35px w-md-40px h-md-40px position-relative"
         data-kt-menu-trigger="{default: 'click', lg: 'click'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end"
         title="تفاعلات الأعضاء" id="ma_trigger">
        <i class="ki-duotone ki-messages fs-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
        <span id="header_activity_badge" class="ma-badge{{ $maCounts['total'] > 0 ? '' : ' d-none' }}">{{ $maCounts['total'] > 99 ? '99+' : $maCounts['total'] }}</span>
    </div>

    <div class="menu menu-sub menu-sub-dropdown menu-column w-350px w-lg-400px ma-menu" data-kt-menu="true" id="ma_menu">
        <div class="ma-menu__head">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h3 class="ma-menu__title">تفاعلات الأعضاء</h3>
                    <span class="ma-menu__sub"><span id="ma_unread_total">{{ $maCounts['total'] }}</span> غير مقروءة</span>
                </div>
                <span class="ma-live" title="تحديث لحظي"><span class="ma-live__dot"></span>مباشر</span>
            </div>
            <div class="ma-tabs" role="tablist">
                @foreach($maTabs as $key => $label)
                    <button type="button" class="ma-tab{{ $key === 'all' ? ' is-active' : '' }}" data-ma-filter="{{ $key }}" role="tab" aria-selected="{{ $key === 'all' ? 'true' : 'false' }}">
                        {{ $label }}
                        @if($key !== 'all')
                            <span class="ma-tab__count{{ ($maCounts[$key] ?? 0) > 0 ? '' : ' d-none' }}" data-ma-count="{{ $key }}">{{ $maCounts[$key] ?? 0 }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <div class="ma-list scroll-y mh-375px" id="ma_list">
            @foreach($maItems as $a)
                @include('admin.media_activities.parts.feed-item', ['a' => $a])
            @endforeach
            <div class="ma-empty{{ count($maItems) ? ' d-none' : '' }}" id="ma_empty">
                <i class="ki-duotone ki-messages fs-3x text-gray-300 mb-3"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                <span>لا توجد تفاعلات بعد</span>
            </div>
        </div>

        <div class="ma-menu__foot">
            <button type="button" class="btn btn-sm btn-light" data-ma-read-all>
                <i class="ki-duotone ki-check-circle fs-4"><span class="path1"></span><span class="path2"></span></i>
                تعليم الكل كمقروء
            </button>
            <a href="{{ route('media_activities.view') }}" class="btn btn-sm btn-light-primary">عرض كل التفاعلات</a>
        </div>
    </div>
</div>
