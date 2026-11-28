@extends('frontend.layouts.master')

@section('title', __('site.digital_media') . ' — ' . ($mysettings->{'title_' . trans('site.lang')} ?? ''))

@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/plyr@3.7.8/dist/plyr.css" />
<link href="{{ asset_v('assets/front/css/digital-media.css') }}" rel="stylesheet" />
@endsection

@section('content')
<section id="section-hero" class="jarallax text-light">
    <img src="{{ asset('assets/front/images/bg/3.jpg') }}" class="jarallax-img" alt="">
    <div class="text-center">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h1 class="title-3">@lang('site.digital_media')</h1>
                    <p class="fs-5 text-white">@lang('site.podcast') · @lang('site.live_stream') · @lang('site.short_videos') · @lang('site.long_videos')</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="section-digital-media" class="dm-page" data-bgimage="url({{ asset('assets/front/images/bg/6.png') }}) top right no-repeat">
    <div class="container">
        <div class="dm-filters wow fadeInUp">
            <a href="{{ route('digital_media.public') }}" class="dm-filter{{ !$current_type ? ' is-active' : '' }}">@lang('site.all')</a>
            <a href="{{ route('digital_media.public', ['type' => 'podcast']) }}" class="dm-filter{{ $current_type === 'podcast' ? ' is-active' : '' }}">@lang('site.podcast')</a>
            <a href="{{ route('digital_media.public', ['type' => 'live']) }}" class="dm-filter{{ $current_type === 'live' ? ' is-active' : '' }}">@lang('site.live_stream')</a>
            <a href="{{ route('digital_media.public', ['type' => 'short_video']) }}" class="dm-filter{{ $current_type === 'short_video' ? ' is-active' : '' }}">@lang('site.short_videos')</a>
            <a href="{{ route('digital_media.public', ['type' => 'long_video']) }}" class="dm-filter{{ $current_type === 'long_video' ? ' is-active' : '' }}">@lang('site.long_videos')</a>
        </div>

        @if($tags->count())
        <div class="dm-tags wow fadeInUp">
            @foreach($tags as $tag)
                <a href="{{ route('digital_media.public', array_filter(['type' => $current_type, 'tag' => $tag->slug])) }}"
                   class="dm-tag{{ $current_tag === $tag->slug ? ' is-active' : '' }}">#{{ $tag->localizedName() }}</a>
            @endforeach
        </div>
        @endif

        <div class="row g-4 mt-2">
            @forelse($items as $item)
                <div class="col-md-4 col-sm-6 wow fadeInUp">
                    @include('frontend.digital_media.partials.card', ['item' => $item, 'compact' => false])
                </div>
            @empty
                <div class="col-12 text-center py-5 text-muted">@lang('site.no_media_yet')</div>
            @endforelse
        </div>

        <div class="mt-5 d-flex justify-content-center">
            {{ $items->withQueryString()->links() }}
        </div>
    </div>
</section>

@include('frontend.digital_media.partials.player-modal')
@endsection

@section('js')
@include('frontend.digital_media.partials.player-scripts')
@endsection
