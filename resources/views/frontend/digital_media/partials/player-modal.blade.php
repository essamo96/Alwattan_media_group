@php
    $dmMember = auth('member')->user();
    $dmMemberInitial = $dmMember ? mb_strtoupper(mb_substr(trim($dmMember->name), 0, 1)) : '';
@endphp
<div id="dm-player-modal" class="dm-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="dm-modal-title">
    <div class="dm-modal__backdrop" data-dm-close></div>
    <div class="dm-modal__dialog" role="document">
        <button type="button" class="dm-modal__close" data-dm-close aria-label="@lang('site.close')">
            @include('frontend.digital_media.partials.icon', ['name' => 'close', 'stroke' => '2.4'])
        </button>

        <div class="dm-modal__player-wrap">
            <div id="dm-player-stage" class="dm-modal__stage">
                {{-- Filled by JS: video / audio / iframe --}}
            </div>
        </div>

        <div class="dm-modal__content">
            <div class="dm-modal__head">
                <span id="dm-modal-type" class="dm-chip"></span>
                <h3 id="dm-modal-title" class="dm-modal__title"></h3>
                <div class="dm-modal__stats">
                    <span class="dm-modal__stat">
                        @include('frontend.digital_media.partials.icon', ['name' => 'eye'])
                        <b id="dm-modal-views">0</b> @lang('site.views')
                    </span>
                    <span id="dm-modal-tags" class="dm-modal__tags"></span>
                </div>
            </div>

            <div class="dm-actionbar" role="toolbar" aria-label="@lang('site.digital_media')">
                <button type="button" id="dm-modal-fav" class="dm-action dm-action--fav" aria-pressed="false">
                    @include('frontend.digital_media.partials.icon', ['name' => 'heart'])
                    <span class="dm-action__label" data-on="@lang('site.favorited')" data-off="@lang('site.favorite')">@lang('site.favorite')</span>
                    <span class="dm-action__count" id="dm-fav-count">0</span>
                </button>
                <button type="button" id="dm-modal-save" class="dm-action dm-action--save" aria-pressed="false">
                    @include('frontend.digital_media.partials.icon', ['name' => 'bookmark'])
                    <span class="dm-action__label" data-on="@lang('site.saved')" data-off="@lang('site.save')">@lang('site.save')</span>
                </button>
                <button type="button" id="dm-modal-comments" class="dm-action dm-action--comments">
                    @include('frontend.digital_media.partials.icon', ['name' => 'comment'])
                    <span class="dm-action__label">@lang('site.comments')</span>
                    <span class="dm-action__count" id="dm-comments-count">0</span>
                </button>
                <button type="button" id="dm-modal-buy" class="dm-action dm-action--buy d-none" aria-expanded="false" aria-controls="dm-purchase-box">
                    @include('frontend.digital_media.partials.icon', ['name' => 'cart'])
                    <span class="dm-action__label">@lang('site.request_purchase')</span>
                </button>
            </div>

            <div id="dm-purchase-box" class="dm-purchase d-none">
                <label for="dm-purchase-note" class="dm-purchase__label">@lang('site.purchase_note')</label>
                <textarea id="dm-purchase-note" class="dm-textarea" rows="2" maxlength="1000"></textarea>
                <div class="dm-purchase__bar">
                    <button type="button" id="dm-purchase-cancel" class="dm-btn dm-btn--ghost">@lang('site.cancel')</button>
                    <button type="button" id="dm-purchase-submit" class="dm-btn dm-btn--primary">
                        @include('frontend.digital_media.partials.icon', ['name' => 'send'])
                        @lang('site.submit_purchase')
                    </button>
                </div>
            </div>

            <p id="dm-modal-desc" class="dm-modal__desc"></p>

            <section class="dm-comments" id="dm-comments" aria-labelledby="dm-comments-title">
                <h4 class="dm-comments__title" id="dm-comments-title">
                    @lang('site.comments')
                    <span class="dm-comments__count" id="dm-comments-count-head">0</span>
                </h4>

                <div id="dm-guest-prompt" class="dm-guest d-none">
                    <span class="dm-guest__icon">@include('frontend.digital_media.partials.icon', ['name' => 'lock'])</span>
                    <p class="dm-guest__text">@lang('site.membership_required')</p>
                    <div class="dm-guest__actions">
                        <a id="dm-login-link" href="{{ route('portal.login') }}" class="dm-btn dm-btn--primary">
                            @include('frontend.digital_media.partials.icon', ['name' => 'login'])
                            @lang('site.login')
                        </a>
                        <a id="dm-register-link" href="{{ route('portal.register') }}" class="dm-btn dm-btn--ghost">@lang('site.join_now')</a>
                    </div>
                </div>

                <form id="dm-comment-form" class="dm-compose d-none" novalidate>
                    <span class="dm-avatar dm-avatar--me" aria-hidden="true">{{ $dmMemberInitial }}</span>
                    <div class="dm-compose__main">
                        <div id="dm-reply-label" class="dm-reply-chip d-none">
                            <span id="dm-reply-text"></span>
                            <button type="button" id="dm-reply-cancel" aria-label="@lang('site.cancel')">
                                @include('frontend.digital_media.partials.icon', ['name' => 'close', 'stroke' => '2.4'])
                            </button>
                        </div>
                        <input type="hidden" id="dm-reply-to" value="">
                        <textarea id="dm-comment-body" class="dm-textarea" rows="2" maxlength="2000" placeholder="@lang('site.write_comment')" aria-label="@lang('site.write_comment')"></textarea>
                        <div class="dm-compose__bar">
                            <button type="submit" class="dm-btn dm-btn--primary dm-compose__send" disabled>
                                @include('frontend.digital_media.partials.icon', ['name' => 'send'])
                                @lang('site.send_comment')
                            </button>
                        </div>
                    </div>
                </form>

                <div id="dm-comments-list" class="dm-comments__list"></div>
                <p id="dm-comments-empty" class="dm-comments__empty d-none">@lang('site.be_first_comment')</p>
            </section>
        </div>

        <div id="dm-modal-toast" class="dm-toast" role="status" aria-live="polite"></div>
    </div>
</div>
