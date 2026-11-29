@extends('layouts.user_portal')

@section('title', __('لوحة التحكم'))
@section('page-title', __('لوحة التحكم'))

@php
    $active_menu = 'dashboard';
@endphp

@section('content')
@php
    $stats = [
        ['label' => __('المفضلة'), 'value' => $favorites_count, 'route' => 'portal.favorites', 'icon' => 'ki-heart', 'paths' => 2, 'bg' => 'bg-light-danger', 'fg' => 'text-danger'],
        ['label' => __('المحفوظات'), 'value' => $saves_count, 'route' => 'portal.saves', 'icon' => 'ki-bookmark', 'paths' => 2, 'bg' => 'bg-light-warning', 'fg' => 'text-warning'],
        ['label' => __('تعليقاتي وردودي'), 'value' => $comments_count, 'route' => 'portal.comments', 'icon' => 'ki-message-text-2', 'paths' => 3, 'bg' => 'bg-light-primary', 'fg' => 'text-primary'],
        ['label' => __('طلبات الشراء'), 'value' => $purchases_count, 'route' => 'portal.purchases', 'icon' => 'ki-handcart', 'paths' => 0, 'bg' => 'bg-light-success', 'fg' => 'text-success'],
    ];
@endphp

<div class="card pt-hero mb-6 mb-xl-8">
    <div class="card-body d-flex flex-wrap align-items-center gap-5 py-8 position-relative" style="z-index:1">
        <div class="pt-hero__avatar"><i class="ki-duotone ki-user fs-2x"><span class="path1"></span><span class="path2"></span></i></div>
        <div class="flex-grow-1 min-w-0">
            <h2 class="pt-hero__title">{{ __('مرحباً') }}، {{ $member->name }}</h2>
            <div class="pt-hero__meta mt-1">
                <span dir="ltr">{{ $member->email }}</span>
                @if($member->approved_at)
                    <span class="mx-2">•</span>{{ __('عضو منذ') }} {{ $member->approved_at->translatedFormat('F Y') }}
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3">
            <a href="{{ url('/' . app()->getLocale() . '/digital-media') }}" class="btn btn-sm btn-pt-light">
                <i class="ki-duotone ki-youtube fs-3 text-primary"><span class="path1"></span><span class="path2"></span></i>{{ __('تصفح الإعلام الرقمي') }}
            </a>
            <a href="{{ route('portal.notifications') }}" class="btn btn-sm btn-pt-ghost">
                <i class="ki-duotone ki-notification-bing fs-3 text-white"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                {{ __('الإشعارات') }}
                @if($unread_notifications > 0)<span class="badge badge-circle bg-danger text-white ms-1">{{ $unread_notifications }}</span>@endif
            </a>
        </div>
    </div>
</div>

<div class="row g-5 g-xl-6 mb-6 mb-xl-8">
    @foreach($stats as $st)
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route($st['route']) }}" class="pt-stat">
                <span class="pt-stat__icon {{ $st['bg'] }}">
                    <i class="ki-duotone {{ $st['icon'] }} fs-2x {{ $st['fg'] }}">@for($i = 1; $i <= $st['paths']; $i++)<span class="path{{ $i }}"></span>@endfor</i>
                </span>
                <span>
                    <span class="pt-stat__num">{{ number_format($st['value']) }}</span>
                    <span class="pt-stat__label">{{ $st['label'] }}</span>
                </span>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-5 g-xl-6">
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header border-0">
                <h3 class="card-title">{{ __('آخر الإشعارات') }}</h3>
                <div class="card-toolbar">
                    <a href="{{ route('portal.notifications') }}" class="btn btn-sm btn-light-primary">{{ __('عرض الكل') }}</a>
                </div>
            </div>
            <div class="card-body pt-0">
                @forelse($latest_notifications as $n)
                    @include('portal.partials.notification-item', ['n' => $n, 'compact' => true])
                @empty
                    <div class="pt-empty">
                        <i class="ki-duotone ki-notification-bing fs-3x text-gray-300"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                        {{ __('لا توجد إشعارات بعد') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header border-0">
                <h3 class="card-title">{{ __('آخر طلبات الشراء') }}</h3>
                <div class="card-toolbar">
                    <a href="{{ route('portal.purchases') }}" class="btn btn-sm btn-light-primary">{{ __('عرض الكل') }}</a>
                </div>
            </div>
            <div class="card-body pt-0">
                @forelse($recent_purchases as $p)
                    <div class="d-flex align-items-center gap-4 py-3 pt-row">
                        @include('portal.partials.media-thumb', ['item' => $p->mediaItem])
                        <div class="flex-grow-1 min-w-0">
                            <div class="pt-media-title text-truncate">{{ optional($p->mediaItem)->localizedTitle() ?? '—' }}</div>
                            <div class="text-muted fs-8">{{ optional($p->created_at)->diffForHumans() }}</div>
                        </div>
                        @include('portal.partials.purchase-status', ['status' => $p->status])
                    </div>
                @empty
                    <div class="pt-empty">
                        <i class="ki-duotone ki-handcart fs-3x text-gray-300"></i>
                        {{ __('لا توجد طلبات شراء بعد') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
