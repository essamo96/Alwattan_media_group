@extends('frontend.layouts.master')

@section('title', ($share_item['title'] ?? __('site.digital_media')) . ' — ' . ($mysettings->{'title_' . trans('site.lang')} ?? ''))

@if(!empty($share_item))
@section('og')
<link rel="canonical" href="{{ $share_item['url'] }}">
<meta property="og:type" content="{{ $share_item['type'] }}">
<meta property="og:title" content="{{ $share_item['title'] }}">
<meta property="og:description" content="{{ $share_item['description'] }}">
<meta property="og:url" content="{{ $share_item['url'] }}">
<meta property="og:locale" content="{{ trans('site.lang') === 'en' ? 'en_US' : 'ar_AR' }}">
<meta property="og:image" content="{{ $share_item['image'] }}">
<meta property="og:image:secure_url" content="{{ $share_item['image'] }}">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $share_item['title'] }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $share_item['title'] }}">
<meta name="twitter:description" content="{{ $share_item['description'] }}">
<meta name="twitter:image" content="{{ $share_item['image'] }}">
@endsection
@endif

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
                    <p class="fs-5 text-white">@lang('site.podcast') · @lang('site.audio_clips') · @lang('site.live_stream') · @lang('site.short_videos') · @lang('site.long_videos')</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="section-digital-media" class="dm-page" data-bgimage="url({{ asset('assets/front/images/bg/6.png') }}) top right no-repeat">
    <div class="container">
        <div class="dm-filters wow fadeInUp">
            <a href="{{ route('digital_media.public') }}" class="dm-filter{{ !$current_type ? ' is-active' : '' }}">
                @include('frontend.digital_media.partials.icon', ['name' => 'grid', 'stroke' => '2'])
                <span>@lang('site.all')</span>
            </a>
            @foreach(['podcast' => 'site.podcast', 'audio' => 'site.audio_clips', 'live' => 'site.live_stream', 'short_video' => 'site.short_videos', 'long_video' => 'site.long_videos'] as $filterType => $filterLabel)
                <a href="{{ route('digital_media.public', ['type' => $filterType]) }}" class="dm-filter{{ $current_type === $filterType ? ' is-active' : '' }}">
                    @include('frontend.digital_media.partials.icon', ['name' => $filterType, 'stroke' => '2'])
                    <span>@lang($filterLabel)</span>
                </a>
            @endforeach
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

        <div class="mt-5">
            {{ $items->appends(request()->except(['media', 'page']))->onEachSide(1)->links('frontend.digital_media.partials.pagination') }}
        </div>
    </div>
</section>

@include('frontend.digital_media.partials.player-modal')
@endsection

@section('js')
@include('frontend.digital_media.partials.player-scripts')
@endsection
