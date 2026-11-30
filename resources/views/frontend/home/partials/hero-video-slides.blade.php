{{-- شرائح فيديوهات المحتوى الرقمي داخل قسم الهيرو نفسه (#section-hero.hero-unified).
     كل شريحة طبقة كاملة فوق صور السلايدر القديم؛ الدورة: الفيديوهات أولاً ثم الشرائح القديمة ثم تعود.
     تُدار كلها (مع أزرار ونقاط موحّدة) من assets/front/js/home-media.js. يُطبع هذا الجزء فقط عند وجود فيديوهات. --}}
@php
    $heroRtl = trans('site.dir') === 'rtl';
    $heroOldCount = count($slides);
    $heroTotal = $hero_videos->count() + $heroOldCount;
    $heroDisplay = $hero_display ?? ['logo' => null, 'logo_position' => 'top-left', 'logo_size' => 14];
    $heroTypeLabels = [
        'podcast' => __('site.podcast'), 'audio' => __('site.audio_clips'), 'live' => __('site.live_stream'),
        'short_video' => __('site.short_videos'), 'long_video' => __('site.long_videos'),
    ];
@endphp

@foreach($hero_videos as $item)
    @php
        $subtitle = $item->localizedHeroSubtitle();
        $excerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($item->localizedDescription()))), 210);
        $duration = $item->durationLabel();
        $poster = $item->posterSet(); // light WebP sizes instead of the original upload
        // playable source in the page itself: one request less before the first frame
        $pageSource = \App\Http\Controllers\Frontend\DigitalMediaController::sourceForPage($item);
        $titleWords = preg_split('/\s+/u', trim($item->localizedTitle()), -1, PREG_SPLIT_NO_EMPTY);
        $heroTags = $item->relationLoaded('tags') ? $item->tags->take(4) : collect();
        $heroCat = $item->category;
    @endphp
    <div class="hvs__slide{{ $loop->first ? ' is-active' : '' }}" data-index="{{ $loop->index }}" data-media-id="{{ $item->id }}"
        @if($pageSource) data-source='@json($pageSource)' @endif
        role="group" aria-roledescription="slide"
        aria-label="{{ __('site.slide_of', ['current' => $loop->iteration, 'total' => $heroTotal]) }}"
        @unless($loop->first) aria-hidden="true" inert @endunless>

        {{-- خلفية الشريحة: غلاف الفيديو مموّهاً فوق تدرّج هوية الموقع --}}
        <span class="hvs__ambient" aria-hidden="true"
            @if($loop->first) style="background-image:url('{{ e($poster['small']) }}')" @else data-bg="{{ $poster['small'] }}" @endif></span>

        <div class="container hvs__container">
            <div class="hvs__grid">
                <div class="hvs__content">
                    {{-- التصنيف + الوسوم (حتى 4) كرقائق قابلة للنقر --}}
                    @if($heroCat || $heroTags->isNotEmpty())
                        <div class="hvs__chips">
                            @if($heroCat)
                                <a class="hvs-chip hvs-chip--cat" href="{{ route('digital_media.public', ['type' => $heroCat->type]) }}" style="--c:0">
                                    @include('frontend.digital_media.partials.icon', ['name' => array_key_exists($heroCat->type, $heroTypeLabels) ? $heroCat->type : 'grid', 'stroke' => '2'])
                                    <span>{{ $heroCat->localizedName() }}</span>
                                </a>
                            @endif
                            @foreach($heroTags as $tag)
                                <a class="hvs-chip" href="{{ route('digital_media.public', ['tag' => $tag->slug]) }}" style="--c:{{ $loop->iteration }}">
                                    <span class="hvs-chip__hash" aria-hidden="true">#</span>{{ $tag->localizedName() }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                    {{-- العنوان يظهر كلمة كلمة (لا حرفاً حرفاً: تقطيع الحروف العربية يكسر اتصالها) --}}
                    <h2 class="hvs__title">
                        @foreach($titleWords as $word)<span class="hvs-word"><span class="hvs-word__in" style="--w:{{ $loop->index }}">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach
                    </h2>
                    @if($subtitle !== '')
                        <p class="hvs__subtitle">{{ $subtitle }}</p>
                    @endif
                    @if($excerpt !== '')
                        {{-- النص كاملاً في الصفحة (للمحركات وبدون JS)؛ home-media.js يعيد كتابته حرفاً بحرف --}}
                        <p class="hvs__desc" data-typewriter>{{ $excerpt }}</p>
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
                                sizes="(max-width: 991px) 92vw, 58vw"
                                @if($loop->first) src="{{ $poster['src'] }}" srcset="{{ $poster['srcset'] }}" fetchpriority="high"
                                @else data-src="{{ $poster['src'] }}" data-srcset="{{ $poster['srcset'] }}" @endif>
                            <div class="hvs__stage" data-hvs-stage></div>
                            @if(!empty($heroDisplay['logo']))
                                <img class="hvs__logo hvs__logo--{{ $heroDisplay['logo_position'] }}" src="{{ $heroDisplay['logo'] }}" alt=""
                                    style="--logo-size: {{ (int) $heroDisplay['logo_size'] }}%" decoding="async" draggable="false">
                            @endif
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
