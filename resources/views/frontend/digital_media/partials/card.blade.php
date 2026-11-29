@php
    $compact = $compact ?? false;
    $thumb = $item->thumbnail
        ? (\Illuminate\Support\Str::startsWith($item->thumbnail, ['http://', 'https://']) ? $item->thumbnail : url(ltrim($item->thumbnail, '/')))
        : asset('assets/front/images/misc/1.jpg');
    $type = optional($item->category)->type;
    $typeLabels = [
        'podcast' => __('site.podcast'),
        'audio' => __('site.audio_clips'),
        'live' => __('site.live_stream'),
        'short_video' => __('site.short_videos'),
        'long_video' => __('site.long_videos'),
    ];
    $typeLabel = $typeLabels[$type] ?? __('site.digital_media');
    $isFav = \App\Services\MediaMemberState::isFavorite($item->id);
    $isSaved = \App\Services\MediaMemberState::isSaved($item->id);
    $duration = (int) $item->duration;
    $durationLabel = $duration > 0
        ? ($duration >= 3600 ? gmdate('G:i:s', $duration) : gmdate('i:s', $duration))
        : null;
@endphp
<article class="dm-card{{ $compact ? ' dm-card--compact' : '' }}" data-media-id="{{ $item->id }}">
    <button type="button" class="dm-card__media dm-open-player" data-media-id="{{ $item->id }}" aria-label="@lang('site.play_now'): {{ $item->localizedTitle() }}">
        <img src="{{ $thumb }}" alt="" loading="lazy">
        <span class="dm-card__play" aria-hidden="true">
            @include('frontend.digital_media.partials.icon', ['name' => $item->media_type === 'audio' ? 'headphones' : 'play', 'class' => $item->media_type === 'audio' ? '' : 'dm-svg--play'])
        </span>
        @if($type === 'live')
            <span class="dm-card__live">@lang('site.live_stream')</span>
        @endif
        @if($item->is_purchasable)
            <span class="dm-card__badge" title="@lang('site.purchasable')">
                @include('frontend.digital_media.partials.icon', ['name' => 'cart', 'stroke' => '2.1'])
            </span>
        @endif
        @if($durationLabel)
            <span class="dm-card__duration" dir="ltr">{{ $durationLabel }}</span>
        @endif
    </button>
    <div class="dm-card__body">
        <span class="dm-card__type">
            @if(isset($typeLabels[$type]))
                @include('frontend.digital_media.partials.icon', ['name' => $type, 'stroke' => '2.1'])
            @endif
            <span>{{ $typeLabel }}</span>
        </span>
        <h4 class="dm-card__title">
            <button type="button" class="dm-open-player" data-media-id="{{ $item->id }}">{{ $item->localizedTitle() }}</button>
        </h4>
        @unless($compact)
            <p class="dm-card__excerpt">{{ \Illuminate\Support\Str::limit(strip_tags(app()->getLocale() === 'en' && $item->description_en ? $item->description_en : $item->description_ar), 90) }}</p>
        @endunless
        <div class="dm-card__meta">
            <span class="dm-card__views" title="{{ number_format($item->views_count) }} @lang('site.views')">
                @include('frontend.digital_media.partials.icon', ['name' => 'eye'])
                <span>{{ number_format($item->views_count) }}</span>
            </span>
            <span class="dm-card__actions">
                <button type="button" class="dm-icon-btn dm-icon-btn--fav dm-fav-btn{{ $isFav ? ' is-active' : '' }}" data-media-id="{{ $item->id }}"
                        aria-pressed="{{ $isFav ? 'true' : 'false' }}" aria-label="@lang('site.favorite')" title="@lang('site.favorite')">
                    @include('frontend.digital_media.partials.icon', ['name' => 'heart'])
                </button>
                <button type="button" class="dm-icon-btn dm-icon-btn--save dm-save-btn{{ $isSaved ? ' is-active' : '' }}" data-media-id="{{ $item->id }}"
                        aria-pressed="{{ $isSaved ? 'true' : 'false' }}" aria-label="@lang('site.save')" title="@lang('site.save')">
                    @include('frontend.digital_media.partials.icon', ['name' => 'bookmark'])
                </button>
                <button type="button" class="dm-icon-btn dm-icon-btn--share dm-card-share"
                        data-share-url="{{ route('digital_media.public', ['media' => $item->id]) }}"
                        data-share-title="{{ $item->localizedTitle() }}"
                        aria-haspopup="dialog" aria-expanded="false"
                        aria-label="@lang('site.share')" title="@lang('site.share')">
                    @include('frontend.digital_media.partials.icon', ['name' => 'share'])
                </button>
            </span>
        </div>
    </div>
</article>
