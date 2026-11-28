@extends('layouts.admin')

@section('title', 'تفاعلات الأعضاء')

@section('page-title')
تفاعلات الأعضاء
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">تفاعلات الأعضاء</li>
@endsection

@php
    $cards = [
        '' => ['label' => 'كل التفاعلات', 'icon' => 'ki-messages', 'color' => 'dark', 'total' => $group_totals['all'], 'new' => $unread_counts['total']],
        'comments' => ['label' => 'التعليقات والردود', 'icon' => 'ki-message-text-2', 'color' => 'primary', 'total' => $group_totals['comments'], 'new' => $unread_counts['comments']],
        'favorites' => ['label' => 'المفضلة', 'icon' => 'ki-heart', 'color' => 'danger', 'total' => $group_totals['favorites'], 'new' => $unread_counts['favorites']],
        'saves' => ['label' => 'المحفوظات', 'icon' => 'ki-bookmark', 'color' => 'warning', 'total' => $group_totals['saves'], 'new' => $unread_counts['saves']],
        'likes' => ['label' => 'الإعجابات بالتعليقات', 'icon' => 'ki-like', 'color' => 'success', 'total' => $group_totals['likes'], 'new' => $unread_counts['likes']],
    ];
@endphp

@section('content')
<div class="ma-stats">
    @foreach($cards as $key => $card)
        <a href="{{ route('media_activities.view', array_filter(['group' => $key ?: null, 'filter' => $only_unread ? 'unread' : null])) }}"
           class="ma-stat{{ (string) $current_group === (string) $key ? ' is-active' : '' }}">
            <span class="symbol symbol-45px">
                <span class="symbol-label bg-light-{{ $card['color'] }}">
                    <i class="ki-duotone {{ $card['icon'] }} fs-2x text-{{ $card['color'] }}"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                </span>
            </span>
            <span>
                <span class="ma-stat__num">{{ number_format($card['total']) }}</span>
                <span class="ma-stat__label">{{ $card['label'] }}</span>
            </span>
            @if($card['new'] > 0)
                <span class="ma-stat__new">{{ $card['new'] }} جديد</span>
            @endif
        </a>
    @endforeach
</div>

<div class="card">
    <div class="card-header border-0 pt-6 align-items-center">
        <div class="card-title flex-column align-items-start">
            <span class="fw-bold text-gray-900">{{ $current_group ? $cards[$current_group]['label'] : 'كل التفاعلات' }}</span>
            <span class="text-muted fs-7 fw-semibold mt-1 d-inline-flex align-items-center gap-2">
                <span class="ma-live__dot" style="display:inline-block"></span> تُحدَّث القائمة لحظياً عند تفاعل الأعضاء
            </span>
        </div>
        <div class="card-toolbar gap-2">
            <div class="btn-group" role="group">
                <a href="{{ route('media_activities.view', array_filter(['group' => $current_group])) }}" class="btn btn-sm {{ $only_unread ? 'btn-light' : 'btn-primary' }}">الكل</a>
                <a href="{{ route('media_activities.view', array_filter(['group' => $current_group, 'filter' => 'unread'])) }}" class="btn btn-sm {{ $only_unread ? 'btn-primary' : 'btn-light' }}">غير المقروءة</a>
            </div>
            <button type="button" class="btn btn-sm btn-light-primary" data-ma-read-all="{{ $current_group }}" id="ma_page_read_all">
                <i class="ki-duotone ki-check-circle fs-4"><span class="path1"></span><span class="path2"></span></i>
                تعليم {{ $current_group ? 'هذا القسم' : 'الكل' }} كمقروء
            </button>
        </div>
    </div>
    <div class="card-body pt-2">
        <div id="ma_page_list" data-group="{{ $current_group }}">
            @forelse($activities as $activity)
                @php($a = $activity->toFeedArray())
                @php($a['url'] = $activity->mediaItem ? route('digital_media.public', ['media' => $activity->media_item_id]) : '#')
                    <a href="{{ $a['url'] }}" target="_blank" rel="noopener" class="ma-item ma-item--page{{ $a['unread'] ? ' is-unread' : '' }}" data-ma-id="{{ $a['id'] }}" data-ma-group="{{ $a['group'] }}">
                        <span class="ma-item__icon bg-light-{{ $a['color'] }}">
                            <i class="ki-duotone {{ $a['icon'] }} fs-2 text-{{ $a['color'] }}"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                        </span>
                        <span class="ma-item__body">
                            <span class="ma-item__line">
                                <b>{{ $a['member_name'] }}</b> {{ $a['label'] }} <b>{{ $a['media_title'] }}</b>
                                @if($activity->member && $activity->member->email)
                                    <span class="text-muted fs-8 ms-1" dir="ltr">{{ $activity->member->email }}</span>
                                @endif
                            </span>
                            @if($a['excerpt'])
                                <span class="ma-item__excerpt">{{ $a['excerpt'] }}</span>
                            @endif
                            <span class="ma-item__time" title="{{ $activity->created_at }}">{{ $a['time'] }} · {{ optional($activity->created_at)->format('Y-m-d H:i') }}</span>
                        </span>
                        <span class="ma-item__dot" aria-hidden="true"></span>
                    </a>
            @empty
                <div class="ma-empty" id="ma_page_empty">
                    <i class="ki-duotone ki-messages fs-3x text-gray-300 mb-3"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                    <span>{{ $only_unread ? 'لا توجد تفاعلات غير مقروءة' : 'لا توجد تفاعلات بعد' }}</span>
                </div>
            @endforelse
        </div>

        @if($activities->hasPages())
            <div class="mt-6 d-flex justify-content-center">{{ $activities->links() }}</div>
        @endif
    </div>
</div>
@endsection
