{{-- شرائح فيديوهات المحتوى الرقمي داخل قسم الهيرو نفسه (#section-hero.hero-unified).
     كل شريحة طبقة كاملة فوق صور السلايدر القديم؛ الدورة: الفيديوهات أولاً ثم الشرائح القديمة ثم تعود.
     تُدار كلها (مع أزرار ونقاط موحّدة) من assets/front/js/home-media.js. يُطبع هذا الجزء فقط عند وجود فيديوهات. --}}
@php
    $heroRtl = trans('site.dir') === 'rtl';
    $heroOldCount = count($slides);
    $heroTotal = $hero_videos->count() + $heroOldCount;
@endphp

@foreach($hero_videos as $item)
    @php
        $subtitle = $item->localizedHeroSubtitle();
        $excerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($item->localizedDescription()))), 210);
        $duration = $item->durationLabel();
    @endphp
    <div class="hvs__slide{{ $loop->first ? ' is-active' : '' }}" data-index="{{ $loop->index }}" data-media-id="{{ $item->id }}"
        role="group" aria-roledescription="slide"
        aria-label="{{ __('site.slide_of', ['current' => $loop->iteration, 'total' => $heroTotal]) }}"
        @unless($loop->first) aria-hidden="true" inert @endunless>

        {{-- خلفية الشريحة: غلاف الفيديو مموّهاً فوق تدرّج هوية الموقع --}}
        <span class="hvs__ambient" aria-hidden="true"
            @if($loop->first) style="background-image:url('{{ e($item->thumbnailUrl()) }}')" @else data-bg="{{ $item->thumbnailUrl() }}" @endif></span>

        <div class="container hvs__container">
            <div class="hvs__grid">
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
                                @if($loop->first) src="{{ $item->thumbnailUrl() }}" fetchpriority="high" @else data-src="{{ $item->thumbnailUrl() }}" @endif>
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
            </div>
        </div>
    </div>
@endforeach

{{-- تنقّل موحّد لكل الشرائح: نقاط الفيديوهات ثم نقاط الشرائح القديمة (بفاصل بسيط بين المجموعتين) --}}
<div class="hero-nav">
    <button type="button" class="hero-nav__arrow" data-hero-prev aria-label="@lang('site.previous_slide')">
        @include('frontend.digital_media.partials.icon', ['name' => $heroRtl ? 'chevron-right' : 'chevron-left', 'stroke' => '2.2'])
    </button>
    <div class="hero-nav__dots">
        @foreach($hero_videos as $item)
            <button type="button" class="hero-nav__dot is-video{{ $loop->first ? ' is-active' : '' }}" data-hero-go="{{ $loop->index }}"
                aria-label="{{ __('site.slide_of', ['current' => $loop->iteration, 'total' => $heroTotal]) }}: {{ $item->localizedTitle() }}"
                @if($loop->first) aria-current="true" @endif>
                <span class="hero-nav__fill"></span>
            </button>
        @endforeach
        @foreach($slides as $item)
            @php
                $oldIndex = $hero_videos->count() + $loop->index;
            @endphp
            <button type="button" class="hero-nav__dot{{ $loop->first ? ' is-group-start' : '' }}" data-hero-go="{{ $oldIndex }}"
                aria-label="{{ __('site.slide_of', ['current' => $oldIndex + 1, 'total' => $heroTotal]) }}: {{ trim(strip_tags($item->name . ' ' . $item->name1)) }}">
                <span class="hero-nav__fill"></span>
            </button>
        @endforeach
    </div>
    <button type="button" class="hero-nav__arrow" data-hero-next aria-label="@lang('site.next_slide')">
        @include('frontend.digital_media.partials.icon', ['name' => $heroRtl ? 'chevron-left' : 'chevron-right', 'stroke' => '2.2'])
    </button>
</div>
