{{-- Live member notifications (portal + public site). Approved members only. --}}
@php($rtMember = auth('member')->user())
@if($rtMember && $rtMember->isApproved() && config('broadcasting.connections.pusher.key'))
<script src="https://js.pusher.com/8.4/pusher.min.js"></script>
<script src="{{ asset_v('assets/js/realtime-toast.js') }}"></script>
<script src="{{ asset_v('assets/js/portal-notifications.js') }}"></script>
<script>
window.PortalRealtime = {
    key: @json(config('broadcasting.connections.pusher.key')),
    cluster: @json(config('broadcasting.connections.pusher.options.cluster')),
    memberId: {{ (int) $rtMember->id }},
    authEndpoint: @json(url('/broadcasting/auth')),
    csrf: @json(csrf_token()),
    notificationsUrl: @json(route('portal.notifications'))
};
if (window.PortalNotifications) { window.PortalNotifications.init(window.PortalRealtime); }
</script>
@endif
