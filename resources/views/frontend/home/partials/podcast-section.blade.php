{{-- قسم البودكاست المستقل ("أصوات من غزة" افتراضياً — العنوان والوصف والتصنيف من إعدادات الموقع).
     الحلقات تُشغَّل في مشغّل الإعلام الرقمي المنبثق (.dm-open-player) بنفس منطق التشفير/التشغيل المباشر. --}}
@if(!empty($podcast_section))
@php
    $podTitle = $podcast_section['title'];
    $podDesc = $podcast_section['description'] !== '' ? $podcast_section['description'] : __('site.podcast_intro_default');
    $podType = optional(optional($podcast_section['episodes']->first())->category)->type ?: 'podcast';
@endphp
<section id="section-podcast" class="pod" aria-labelledby="pod-title">
    <div class="wm wm-border light wow fadeInDown">@lang('site.podcast')</div>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center wow fadeInUp">
                <h2 id="pod-title">{{ $podTitle }}</h2>
                <div class="separator"><span><i class="fa fa-square"></i></span></div>
                <p class="pod__intro">{{ $podDesc }}</p>
                <div class="spacer-single"></div>
            </div>
        </div>

        <div class="pod__grid" role="list">
            @foreach($podcast_section['episodes'] as $episode)
                @php
                    $epTitle = $episode->localizedTitle();
                    $epDuration = $episode->durationLabel();
                    $epExcerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($episode->localizedDescription()))), 110);
                    $epIsAudio = $episode->media_type === 'audio';
                @endphp
                <article class="pod-card wow fadeInUp" data-wow-delay="{{ ($loop->index % 3) * 0.08 }}s" role="listitem">
                    {{-- الغلاف بصري فقط: زر العنوان ممتد (::after) فوق البطاقة كلها، فتبقى نقطة تركيز واحدة لكل حلقة --}}
                    <div class="pod-card__media" aria-hidden="true">
                        <img src="{{ $episode->thumbnailUrl() }}" alt="" width="640" height="400" loading="lazy" decoding="async">
                        <span class="pod-card__shade" aria-hidden="true"></span>
                        @if($epDuration)
                            <span class="pod-card__duration" dir="ltr">
                                @include('frontend.digital_media.partials.icon', ['name' => 'clock', 'stroke' => '2.1'])
                                {{ $epDuration }}
                            </span>
                        @endif
                        <span class="pod-card__play">
                            @include('frontend.digital_media.partials.icon', ['name' => 'play', 'class' => 'dm-svg--play'])
                        </span>
                    </div>

                    <div class="pod-card__body">
                        @if($episode->category)
                            <span class="pod-card__cat">
                                @include('frontend.digital_media.partials.icon', ['name' => $epIsAudio ? 'mic' : 'long_video', 'stroke' => '2'])
                                {{ $episode->category->localizedName() }}
                            </span>
                        @endif
                        <h3 class="pod-card__title">
                            <button type="button" class="pod-card__open dm-open-player" data-media-id="{{ $episode->id }}"
                                aria-label="{{ $epIsAudio ? __('site.listen_now') : __('site.play_video') }}: {{ $epTitle }}{{ $epDuration ? ' (' . $epDuration . ')' : '' }}">{{ $epTitle }}</button>
                        </h3>
                        @if($epExcerpt !== '')
                            <p class="pod-card__excerpt">{{ $epExcerpt }}</p>
                        @endif

                        {{-- بصمة صوتية ثابتة لكل حلقة (مشتقة من رقمها) — زخرفية فقط --}}
                        <div class="pod-card__wave" aria-hidden="true">
                            @for($bar = 0; $bar < 32; $bar++)
                                <i style="--h:{{ 22 + (crc32($episode->id . ':' . $bar) % 74) }}%"></i>
                            @endfor
                        </div>

                        <div class="pod-card__foot">
                            <span class="pod-card__listen">
                                @include('frontend.digital_media.partials.icon', ['name' => $epIsAudio ? 'headphones' : 'play', 'stroke' => '2'])
                                {{ $epIsAudio ? __('site.listen_now') : __('site.play_video') }}
                            </span>
                            <span class="pod-card__views" title="{{ number_format($episode->views_count) }} @lang('site.views')">
                                @include('frontend.digital_media.partials.icon', ['name' => 'eye'])
                                {{ number_format($episode->views_count) }}
                            </span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('digital_media.public', ['type' => $podType]) }}" class="btn-custom text-white">@lang('site.all_episodes')</a>
        </div>
    </div>
</section>
@endif
