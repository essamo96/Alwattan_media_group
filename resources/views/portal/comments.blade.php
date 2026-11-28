@extends('layouts.user_portal')

@section('title', __('تعليقاتي وردودي'))
@section('page-title', __('تعليقاتي وردودي'))
@php($active_menu = 'comments')

@section('content')
<div class="card">
    <div class="card-body">
        @forelse($comments as $c)
            <div class="d-flex flex-stack py-4 border-bottom">
                <div>
                    <div class="fw-bold">{{ optional($c->mediaItem)->title_ar }}</div>
                    <div class="text-gray-800">{{ $c->body }}</div>
                    @if($c->parent_id)
                        <span class="badge badge-light-info mt-1">{{ __('رد') }}</span>
                    @endif
                </div>
                <span class="text-muted fs-8">{{ $c->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <div class="text-center text-muted py-10">{{ __('لا توجد تعليقات بعد') }}</div>
        @endforelse
        <div class="mt-5">{{ $comments->links() }}</div>
    </div>
</div>
@endsection
