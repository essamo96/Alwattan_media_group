@extends('layouts.user_portal')

@section('title', __('تعليقاتي وردودي'))
@section('page-title', __('تعليقاتي وردودي'))
@php($active_menu = 'comments')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <h3 class="card-title">{{ __('تعليقاتي وردودي') }}</h3>
    </div>
    <div class="card-body pt-0">
        @forelse($comments as $c)
            <div class="pt-comment">
                @include('portal.partials.media-thumb', ['item' => $c->mediaItem])
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        @if($c->mediaItem)
                            <a href="{{ route('digital_media.public', ['media' => $c->media_item_id]) }}" class="pt-media-title">{{ $c->mediaItem->localizedTitle() }}</a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                        @if($c->parent_id)
                            <span class="badge badge-light-info">{{ __('رد') }}</span>
                        @endif
                        <span class="text-muted fs-8 pt-push-end">{{ optional($c->created_at)->diffForHumans() }}</span>
                    </div>
                    <div class="pt-comment__bubble">{{ $c->body }}</div>
                </div>
            </div>
        @empty
            <div class="pt-empty">
                <i class="ki-duotone ki-message-text-2 fs-4x text-gray-300"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                <span class="fs-6">{{ __('لا توجد تعليقات بعد') }}</span>
                <a href="{{ url('/' . app()->getLocale() . '/digital-media') }}" class="btn btn-sm btn-primary mt-2">{{ __('تصفح الإعلام الرقمي') }}</a>
            </div>
        @endforelse
        @if($comments->hasPages())
            <div class="mt-6 d-flex justify-content-center">{{ $comments->links() }}</div>
        @endif
    </div>
</div>
@endsection
