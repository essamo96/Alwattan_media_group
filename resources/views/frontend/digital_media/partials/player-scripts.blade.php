@php($dmConfigMember = auth('member')->user())
<script>
window.DigitalMediaConfig = {
    showUrl: @json(url(app()->getLocale() . '/digital-media')),
    locale: @json(app()->getLocale()),
    isMember: @json($dmConfigMember && $dmConfigMember->isApproved()),
    csrf: @json(csrf_token()),
    loginUrl: @json(route('portal.login')),
    siteName: @json(trans('portal.brand')),
    routes: {
        syncFavorites: @json(route('digital_media.favorites.sync'))
    },
    i18n: {
        favoriteAdded: @json(__('site.favorite_added')),
        favoriteRemoved: @json(__('site.favorite_removed')),
        saveAdded: @json(__('site.save_added')),
        saveRemoved: @json(__('site.save_removed')),
        saveRequiresLogin: @json(__('site.save_requires_login')),
        reply: @json(__('site.reply')),
        replyingTo: @json(__('site.replying_to')),
        you: @json(app()->getLocale() === 'en' ? 'You' : 'أنت'),
        commentSent: @json(__('site.comment_sent')),
        membershipRequired: @json(__('site.membership_required')),
        purchaseSent: @json(__('site.purchase_sent')),
        error: @json(__('site.error_generic')),
        loading: @json(__('site.loading')),
        linkCopied: @json(__('site.link_copied')),
        share: @json(__('site.share')),
        copyLink: @json(__('site.copy_link')),
        email: @json(__('site.share_email')),
        audio: @json(__('site.audio_label')),
        externalOpen: @json(__('site.external_open')),
        externalUnembeddable: @json(__('site.external_unembeddable')),
        externalSource: @json(__('site.external_source'))
    }
};
</script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.7/dist/hls.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/plyr@3.7.8/dist/plyr.polyfilled.min.js"></script>
<script src="{{ asset_v('assets/front/js/digital-media.js') }}"></script>
