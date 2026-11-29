@php
    $featured = $digital_media_featured ?? [];
    $tabs = [
        'podcast' => ['label' => __('site.podcast'), 'icon' => 'fa-microphone'],
        'live' => ['label' => __('site.live_stream'), 'icon' => 'fa-rss'],
        'short_video' => ['label' => __('site.short_videos'), 'icon' => 'fa-flash'],
        'long_video' => ['label' => __('site.long_videos'), 'icon' => 'fa-film'],
    ];
    // only types that actually have items; the first of THESE is the active tab
    $available = array_values(array_filter(array_keys($tabs), fn ($t) => !empty($featured[$t]) && $featured[$t]->count()));
    $activeType = $available[0] ?? null;
@endphp

@if($activeType)
<aside class="dm-sidebar wow fadeInUp" aria-label="@lang('site.digital_media')">
    <div class="dm-sidebar__head">
        <div class="dm-sidebar__heading">
            <span class="dm-sidebar__eyebrow">
                @include('frontend.digital_media.partials.icon', ['name' => 'compass', 'stroke' => '2'])
                @lang('site.discover')
            </span>
            <h3 class="dm-sidebar__title">@lang('site.digital_media_world')</h3>
        </div>
        <a href="{{ route('digital_media.public') }}" class="dm-sidebar__all">@lang('site.view_all_media')</a>
    </div>

    <div class="dm-tabs" role="tablist">
        @foreach($available as $type)
            <button type="button"
                class="dm-tab{{ $type === $activeType ? ' is-active' : '' }}"
                data-dm-tab="{{ $type }}"
                role="tab"
                aria-selected="{{ $type === $activeType ? 'true' : 'false' }}">
                <i class="fa {{ $tabs[$type]['icon'] }}" aria-hidden="true"></i>
                <span>{{ $tabs[$type]['label'] }}</span>
            </button>
        @endforeach
    </div>

    <div class="dm-panels">
        @foreach($available as $type)
            <div class="dm-panel{{ $type === $activeType ? ' is-active' : '' }}" data-dm-panel="{{ $type }}" role="tabpanel">
                @foreach($featured[$type] as $item)
                    @include('frontend.digital_media.partials.card', ['item' => $item, 'compact' => true])
                @endforeach
            </div>
        @endforeach
    </div>
</aside>
@endif
