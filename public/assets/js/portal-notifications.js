/**
 * Live member notifications over Pusher (private-member.{id}).
 * Used on the member portal and on the public site for logged-in members:
 *  - modern toast (RealtimeToast) that opens the notification's link
 *  - every `.js-member-unread` badge / `.js-member-unread-text` synced to the true unread count
 *  - new row prepended to the portal header dropdown when present
 *  - «mark all as read» buttons ([data-pn-read-all])
 */
(function (window, document) {
    'use strict';

    // Mirrors App\Notifications\PortalDatabaseNotification::meta()
    function meta(type) {
        type = String(type || '');
        if (type === 'comment_reply') return { toast: 'reply', tone: 'info', ki: 'ki-messages', color: 'info' };
        if (type === 'comment_like') return { toast: 'like', tone: 'success', ki: 'ki-like', color: 'success' };
        if (type.indexOf('purchase_') === 0) {
            var bad = type === 'purchase_rejected';
            return { toast: 'cart', tone: bad ? 'danger' : 'warning', ki: 'ki-handcart', color: bad ? 'danger' : 'warning' };
        }
        if (type === 'membership_approved') return { toast: 'check', tone: 'success', ki: 'ki-check-circle', color: 'success' };
        if (type === 'membership_rejected') return { toast: 'bell', tone: 'danger', ki: 'ki-cross-circle', color: 'danger' };
        return { toast: 'bell', tone: 'primary', ki: 'ki-notification-status', color: 'primary' };
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function isArabic() {
        return (document.documentElement.lang || 'ar').indexOf('ar') === 0;
    }

    function setUnread(n) {
        n = Math.max(0, parseInt(n, 10) || 0);
        document.querySelectorAll('.js-member-unread').forEach(function (el) {
            el.textContent = n > 99 ? '99+' : String(n);
            el.classList.toggle('d-none', n === 0);
            el.classList.remove('is-bump');
            void el.offsetWidth;
            if (n > 0) el.classList.add('is-bump');
        });
        document.querySelectorAll('.js-member-unread-text').forEach(function (el) {
            el.textContent = String(n);
        });
    }

    function currentUnread() {
        var el = document.querySelector('.js-member-unread');
        return el ? (parseInt(el.textContent, 10) || 0) : 0;
    }

    // Keep in sync with resources/views/portal/partials/notification-item.blade.php
    function prependRow(data, title, message, href) {
        var list = document.getElementById('portal_notif_list');
        if (!list) return;
        var m = meta(data.type);
        list.insertAdjacentHTML('afterbegin',
            '<a href="' + esc(href) + '" class="pn-item pn-item--compact is-unread is-new">' +
                '<span class="pn-item__icon bg-light-' + m.color + '">' +
                    '<i class="ki-duotone ' + m.ki + ' fs-2 text-' + m.color + '"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>' +
                '</span>' +
                '<span class="pn-item__body">' +
                    '<span class="pn-item__title">' + esc(title) + '</span>' +
                    (message ? '<span class="pn-item__msg">' + esc(message) + '</span>' : '') +
                    '<span class="pn-item__time">' + (isArabic() ? 'الآن' : 'just now') + '</span>' +
                '</span>' +
                '<span class="pn-item__dot" aria-hidden="true"></span>' +
            '</a>');
        var empty = document.getElementById('portal_notif_empty');
        if (empty) empty.classList.add('d-none');
        var rows = list.querySelectorAll('.pn-item');
        for (var i = 8; i < rows.length; i++) rows[i].remove();
    }

    function bindReadAll(csrf) {
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-pn-read-all]');
            if (!btn) return;
            e.preventDefault();
            fetch(btn.getAttribute('data-url'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (r) {
                if (!r.ok) return;
                setUnread(0);
                document.querySelectorAll('.pn-item.is-unread').forEach(function (el) { el.classList.remove('is-unread'); });
            }).catch(function () {});
        });
    }

    var PortalNotifications = {
        init: function (config) {
            if (!config) return;
            bindReadAll(config.csrf || '');

            if (!window.Pusher || !config.key || !config.memberId) return;

            var pusher = new Pusher(config.key, {
                cluster: config.cluster || 'mt1',
                authEndpoint: config.authEndpoint,
                auth: { headers: { 'X-CSRF-TOKEN': config.csrf, 'X-Requested-With': 'XMLHttpRequest' } }
            });

            var channel = pusher.subscribe('private-member.' + config.memberId);
            channel.bind('portal-alert', function (data) {
                if (!data) return;
                var ar = isArabic();
                var title = ar ? data.title_ar : (data.title_en || data.title_ar);
                var message = ar ? data.message_ar : (data.message_en || data.message_ar);
                var m = meta(data.type);
                var href = data.open_url || data.url || config.notificationsUrl;

                if (window.RealtimeToast) {
                    window.RealtimeToast.show({ title: title, message: message, icon: m.toast, tone: m.tone, url: href });
                }
                setUnread(data.unread_count != null ? data.unread_count : currentUnread() + 1);
                prependRow(data, title, message, href);
            });
        }
    };

    window.PortalNotifications = PortalNotifications;
})(window, document);
