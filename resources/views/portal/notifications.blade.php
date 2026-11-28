@extends('layouts.user_portal')

@section('title', __('مركز الإشعارات'))
@section('page-title', __('مركز الإشعارات'))
@php($active_menu = 'notifications')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6 align-items-center">
        <div class="card-title flex-column align-items-start">
            <span class="fw-bold text-gray-900">{{ __('الإشعارات') }}</span>
            <span class="text-muted fs-7 fw-semibold mt-1"><span class="js-member-unread-text">{{ $unread_count }}</span> {{ __('غير مقروءة') }}</span>
        </div>
        <div class="card-toolbar gap-2">
            <div class="btn-group" role="group">
                <a href="{{ route('portal.notifications') }}" class="btn btn-sm {{ $only_unread ? 'btn-light' : 'btn-primary' }}">{{ __('الكل') }}</a>
                <a href="{{ route('portal.notifications', ['filter' => 'unread']) }}" class="btn btn-sm {{ $only_unread ? 'btn-primary' : 'btn-light' }}">{{ __('غير المقروءة') }}</a>
            </div>
            <button type="button" class="btn btn-sm btn-light-primary" data-pn-read-all data-url="{{ route('portal.notifications.read_all') }}">
                <i class="ki-duotone ki-check-circle fs-4"><span class="path1"></span><span class="path2"></span></i>
                {{ __('تعليم الكل كمقروء') }}
            </button>
        </div>
    </div>
    <div class="card-body pt-2">
        <div class="d-flex flex-column gap-1">
            @forelse($notifications as $n)
                @include('portal.partials.notification-item', ['n' => $n])
            @empty
                <div class="pn-empty py-15">
                    <i class="ki-duotone ki-notification-bing fs-4x text-gray-300 mb-3"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                    <span class="fs-6">{{ $only_unread ? __('لا توجد إشعارات غير مقروءة') : __('لا توجد إشعارات بعد') }}</span>
                </div>
            @endforelse
        </div>
        @if($notifications->hasPages())
            <div class="mt-6 d-flex justify-content-center">{{ $notifications->links() }}</div>
        @endif
    </div>
</div>
@endsection
