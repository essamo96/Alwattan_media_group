@extends('layouts.user_portal')

@section('title', __('طلبات الشراء'))
@section('page-title', __('طلبات الشراء'))
@php($active_menu = 'purchases')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <h3 class="card-title">{{ __('طلبات شراء المقاطع') }}</h3>
        <div class="card-toolbar">
            <a href="{{ url('/' . app()->getLocale() . '/digital-media') }}" class="btn btn-sm btn-light-primary">{{ __('تصفح الإعلام الرقمي') }}</a>
        </div>
    </div>
    <div class="card-body pt-0">
        @if($purchases->count())
            <div class="table-responsive">
                <table class="table align-middle fs-6 gy-4 pt-table mb-0">
                    <thead>
                        <tr>
                            <th class="min-w-250px">{{ __('المحتوى') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="min-w-200px">{{ __('ملاحظة الإدارة') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchases as $p)
                            <tr>
                                <td data-label="{{ __('المحتوى') }}">
                                    <div class="d-flex align-items-center gap-3">
                                        @include('portal.partials.media-thumb', ['item' => $p->mediaItem])
                                        @if($p->mediaItem)
                                            <a href="{{ route('digital_media.public', ['media' => $p->media_item_id]) }}" class="pt-media-title">{{ $p->mediaItem->localizedTitle() }}</a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="{{ __('الحالة') }}">@include('portal.partials.purchase-status', ['status' => $p->status])</td>
                                <td data-label="{{ __('ملاحظة الإدارة') }}">{{ $p->admin_note ?: '—' }}</td>
                                <td data-label="{{ __('التاريخ') }}" class="text-nowrap">{{ optional($p->created_at)->format('Y-m-d') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($purchases->hasPages())
                <div class="mt-6 d-flex justify-content-center">{{ $purchases->links() }}</div>
            @endif
        @else
            <div class="pt-empty">
                <i class="ki-duotone ki-handcart fs-4x text-gray-300"></i>
                <span class="fs-6">{{ __('لا توجد طلبات شراء') }}</span>
            </div>
        @endif
    </div>
</div>
@endsection
