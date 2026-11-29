{{-- سلايدر فيديوهات المحتوى الرقمي — يظهر قبل سلايدر الهيرو الحالي (#section-hero) دون أن يمسّه.
     يُختار محتواه من لوحة التحكم (الوسيط ← تبويب "سلايدر الواجهة")، وإن لم يوجد فيديو محدد لا يُطبع شيء.
     التشغيل يُجلب عند الطلب فقط (digital_media.source) حتى لا تُحمَّل أي فيديوهات مع الصفحة. --}}
@php
    $heroVideos = $hero_videos ?? collect();
    $heroMode = $hero_video_mode ?? 'click';
    $heroTotal = $heroVideos->count();
    $heroRtl = trans('site.dir') === 'rtl';
@endphp
@if($heroTotal > 0)
<section id="section-hero-videos" class="hvs{{ $heroTotal > 1 ? ' hvs--multi' : '' }}"
    aria-roledescription="carousel" aria-label="@lang('site.hero_videos_label')"
    data-mode="{{ $heroMode }}"
    data-interval="{{ $heroMode === 'autoplay_muted' ? 16000 : 8000 }}"
    data-source-base="{{ url(app()->getLocale() . '/digital-media') }}"
    data-label-play="@lang('site.play_video')"
    data-label-pause="@lang('site.pause_video')"
    data-label-unmute="@lang('site.unmute')"
    data-label-mute="@lang('site.mute')">

    <div class="hvs__ambient" aria-hidden="true">
        @foreach($heroVideos as $item)
            <span class="hvs__ambient-img{{ $loop->first ? ' is-active' : '' }}" data-index="{{ $loop->index }}"
                @if($loop->first) style="background-image:url('{{ e($item->thumbnailUrl()) }}')" @else data-bg="{{ $item->thumbnailUrl() }}" @endif></span>
        @endforeach
    </div>

    <div class="container hvs__container">
        <div class="hvs__track">
            @foreach($heroVideos as $item)
                @php
                    $subtitle = $item->localizedHeroSubtitle();
                    $excerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($item->localizedDescription()))), 210);
                    $duration = $item->durationLabel();
                @endphp
                <article class="hvs__slide{{ $loop->first ? ' is-active' : '' }}" data-index="{{ $loop->index }}" data-media-id="{{ $item->id }}"
                    role="group" aria-roledescription="slide"
                    aria-label="{{ __('site.slide_of', ['current' => $loop->iteration, 'total' => $heroTotal]) }}"
                    @unless($loop->first) aria-hidden="true" inert @endunless>

                    <div class="hvs__content">
                        <h2 class="hvs__title">{{ $item->localizedTitle() }}</h2>
                        @if($subtitle !== '')
                            <p class="hvs__subtitle">{{ $subtitle }}</p>
                        @endif
                        @if($excerpt !== '')
                            <p class="hvs__desc">{{ $excerpt }}</p>
                        @endif
                        <div class="hvs__actions">
                            <button type="button" class="hvs-btn hvs-btn--play" data-hvs-play aria-pressed="false">
                                <span class="hvs-btn__icon" aria-hidden="true">
                                    @include('frontend.digital_media.partials.icon', ['name' => 'play', 'class' => 'hvs-ico-play dm-svg--play'])
                                    @include('frontend.digital_media.partials.icon', ['name' => 'pause', 'class' => 'hvs-ico-pause'])
                                </span>
                                <span class="hvs-btn__label" data-hvs-label>@lang('site.play_video')</span>
                            </button>
                            <a class="hvs-btn hvs-btn--ghost" href="{{ route('digital_media.public', ['media' => $item->id]) }}">
                                <span>@lang('site.view_more')</span>
                                @include('frontend.digital_media.partials.icon', ['name' => $heroRtl ? 'chevron-left' : 'chevron-right', 'stroke' => '2.2'])
                            </a>
                        </div>
                    </div>

                    <div class="hvs__media">
                        <div class="hvs__frame">
                            <div class="hvs__screen">
                                <img class="hvs__poster" alt="" width="1280" height="720" decoding="async"
                                    @if($loop->first) src="{{ $item->thumbnailUrl() }}" fetchpriority="high" @else data-src="{{ $item->thumbnailUrl() }}" loading="lazy" @endif>
                                <div class="hvs__stage" data-hvs-stage></div>
                                <button type="button" class="hvs__bigplay" data-hvs-play aria-label="@lang('site.play_video'): {{ $item->localizedTitle() }}">
                                    @include('frontend.digital_media.partials.icon', ['name' => 'play', 'class' => 'dm-svg--play'])
                                </button>
                                <span class="hvs__spinner" aria-hidden="true"></span>
                                @if($duration)
                                    <span class="hvs__duration" dir="ltr">{{ $duration }}</span>
                                @endif
                                <button type="button" class="hvs__mute" data-hvs-mute aria-pressed="false" hidden>
                                    @include('frontend.digital_media.partials.icon', ['name' => 'volume-off', 'class' => 'hvs-ico-muted', 'stroke' => '2'])
                                    @include('frontend.digital_media.partials.icon', ['name' => 'volume', 'class' => 'hvs-ico-sound', 'stroke' => '2'])
                                    <span data-hvs-mute-label>@lang('site.unmute')</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if($heroTotal > 1)
            <div class="hvs__nav">
                <button type="button" class="hvs__arrow" data-hvs-prev aria-label="@lang('site.previous_slide')">
                    @include('frontend.digital_media.partials.icon', ['name' => $heroRtl ? 'chevron-right' : 'chevron-left', 'stroke' => '2.2'])
                </button>
                <div class="hvs__dots">
                    @foreach($heroVideos as $item)
                        <button type="button" class="hvs__dot{{ $loop->first ? ' is-active' : '' }}" data-hvs-go="{{ $loop->index }}"
                            aria-label="{{ __('site.slide_of', ['current' => $loop->iteration, 'total' => $heroTotal]) }}: {{ $item->localizedTitle() }}"
                            @if($loop->first) aria-current="true" @endif>
                            <span class="hvs__dot-fill"></span>
                        </button>
                    @endforeach
                </div>
                <button type="button" class="hvs__arrow" data-hvs-next aria-label="@lang('site.next_slide')">
                    @include('frontend.digital_media.partials.icon', ['name' => $heroRtl ? 'chevron-left' : 'chevron-right', 'stroke' => '2.2'])
                </button>
            </div>
        @endif
    </div>
</section>
@endif
