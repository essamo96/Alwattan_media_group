@extends('layouts.user_portal')

@section('title', __('لوحة التحكم'))
@section('page-title', __('مرحباً') . '، ' . $member->name)

@php($active_menu = 'dashboard')

@section('content')
<div class="row g-5 g-xl-8">
    <div class="col-xl-3">
        <div class="card card-flush bgi-no-repeat bgi-size-contain bgi-position-x-end h-xl-100" style="background-color:#F1416C;background-image:url('{{ asset('assets/metronic/media/svg/shapes/wave-bg-red.svg') }}')">
            <div class="card-header pt-5"><div class="card-title"><span class="text-white fs-2hx fw-bold">{{ $unread_notifications }}</span></div></div>
            <div class="card-body d-flex align-items-end pt-0"><a href="{{ route('portal.notifications') }}" class="text-white fw-semibold">{{ __('إشعارات غير مقروءة') }}</a></div>
        </div>
    </div>
    <div class="col-xl-3">
        <div class="card card-flush h-xl-100">
            <div class="card-header pt-5"><div class="card-title"><span class="fs-2hx fw-bold text-gray-900">{{ $favorites_count }}</span></div></div>
            <div class="card-body d-flex align-items-end pt-0"><a href="{{ route('portal.favorites') }}" class="text-gray-700 fw-semibold">{{ __('المفضلة') }}</a></div>
        </div>
    </div>
    <div class="col-xl-3">
        <div class="card card-flush h-xl-100">
            <div class="card-header pt-5"><div class="card-title"><span class="fs-2hx fw-bold text-gray-900">{{ $comments_count }}</span></div></div>
            <div class="card-body d-flex align-items-end pt-0"><a href="{{ route('portal.comments') }}" class="text-gray-700 fw-semibold">{{ __('تعليقاتي') }}</a></div>
        </div>
    </div>
    <div class="col-xl-3">
        <div class="card card-flush h-xl-100">
            <div class="card-header pt-5"><div class="card-title"><span class="fs-2hx fw-bold text-gray-900">{{ $purchases_count }}</span></div></div>
            <div class="card-body d-flex align-items-end pt-0"><a href="{{ route('portal.purchases') }}" class="text-gray-700 fw-semibold">{{ __('طلبات الشراء') }}</a></div>
        </div>
    </div>
</div>
@endsection
