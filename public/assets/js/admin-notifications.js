/**
 * Admin panel live notifications over Pusher (private-admin-notifications):
 * course registrations, membership requests, purchase requests and the
 * «تفاعلات الأعضاء» feed (comments / replies / favorites / saves / likes).
 * Plain Pusher JS (CDN) + RealtimeToast (assets/js/realtime-toast.js).
 */
(function () {
    'use strict';

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function toast(opts) {
        if (window.RealtimeToast) window.RealtimeToast.show(opts);
    }

    // ---------------------------------------------------------------- chime
    var audioCtx = null;

    function playChime() {
        try {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            audioCtx = audioCtx || new Ctx();
            if (audioCtx.state === 'suspended') audioCtx.resume();

            var now = audioCtx.currentTime;
            // Two-note ascending chime (E6 -> A6), soft attack/decay.
            [{ freq: 1318.51, start: 0 }, { freq: 1760.00, start: 0.14 }].forEach(function (note) {
                var osc = audioCtx.createOscillator();
                var gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.value = note.freq;
                var t0 = now + note.start;
                gain.gain.setValueAtTime(0, t0);
                gain.gain.linearRampToValueAtTime(0.18, t0 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.5);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(t0);
                osc.stop(t0 + 0.55);
            });
        } catch (e) {
            // sound is a nice-to-have, never block the notification itself
        }
    }

    // --------------------------------------------------------- badges
    function setBadge(id, value) {
        var el = document.getElementById(id);
        if (!el) return;
        var n = parseInt(value, 10) || 0;
        el.textContent = n > 99 ? '99+' : String(n);
        el.classList.toggle('d-none', n <= 0);
        el.style.display = n > 0 ? '' : 'none';
        if (n > 0) {
            el.classList.remove('is-bump');
            void el.offsetWidth;
            el.classList.add('is-bump');
        }
    }

    function bumpBadge(id) {
        var el = document.getElementById(id);
        if (!el) return;
        setBadge(id, (parseInt(el.textContent, 10) || 0) + 1);
    }

    // ------------------------------------------- course registrations
    function prependRegistration(name) {
        var list = document.getElementById('registrations_notifications_list');
        if (!list) return;
        var empty = document.getElementById('registrations_notifications_empty');
        if (empty) empty.remove();

        var row = document.createElement('div');
        row.className = 'd-flex flex-stack py-4 notification-item';
        row.innerHTML =
            '<div class="d-flex align-items-center">' +
                '<div class="symbol symbol-35px me-4">' +
                    '<span class="symbol-label bg-light-primary">' +
                        '<i class="ki-duotone ki-profile-user fs-2 text-primary"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>' +
                    '</span>' +
                '</div>' +
                '<div class="mb-0 me-2">' +
                    '<span class="fs-6 text-gray-800 fw-bold">' + esc(name || 'مسجل جديد') + '</span>' +
                    '<div class="text-muted fs-7">طلب تسجيل جديد في الدورة</div>' +
                '</div>' +
            '</div>' +
            '<span class="badge badge-light fs-8">الآن</span>';
        list.insertBefore(row, list.firstChild);
    }

    // ------------------------------------------- member interactions feed
    var TOAST_ICON = { comment: 'comment', reply: 'reply', favorite: 'heart', save: 'bookmark', like: 'like' };
    var TOAST_TONE = { comment: 'primary', reply: 'info', favorite: 'danger', save: 'warning', like: 'success' };
    var currentFilter = 'all';
    var readUrl = null;
    var csrf = '';

    // Keep in sync with resources/views/admin/media_activities/parts/feed-item.blade.php
    function feedItemHtml(a) {
        return '<a href="' + esc(a.url) + '" class="ma-item is-unread is-new" data-ma-id="' + esc(a.id) + '" data-ma-group="' + esc(a.group) + '">' +
            '<span class="ma-item__icon bg-light-' + esc(a.color) + '">' +
                '<i class="ki-duotone ' + esc(a.icon) + ' fs-2 text-' + esc(a.color) + '"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>' +
            '</span>' +
            '<span class="ma-item__body">' +
                '<span class="ma-item__line"><b>' + esc(a.member_name) + '</b> ' + esc(a.label) + ' <b>' + esc(a.media_title) + '</b></span>' +
                (a.excerpt ? '<span class="ma-item__excerpt">' + esc(a.excerpt) + '</span>' : '') +
                '<span class="ma-item__time">' + esc(a.time || 'الآن') + '</span>' +
            '</span>' +
            '<span class="ma-item__dot" aria-hidden="true"></span>' +
        '</a>';
    }

    function applyCounts(counts) {
        if (!counts) return;
        setBadge('header_activity_badge', counts.total);
        setBadge('sidebar_activity_badge', counts.total);
        var total = document.getElementById('ma_unread_total');
        if (total) total.textContent = counts.total || 0;
        ['comments', 'favorites', 'saves', 'likes'].forEach(function (g) {
            document.querySelectorAll('[data-ma-count="' + g + '"]').forEach(function (el) {
                var n = parseInt(counts[g], 10) || 0;
                el.textContent = n;
                el.classList.toggle('d-none', n <= 0);
            });
        });
    }

    function applyFilter() {
        var list = document.getElementById('ma_list');
        if (!list) return;
        var visible = 0;
        list.querySelectorAll('.ma-item').forEach(function (item) {
            var show = currentFilter === 'all' || item.getAttribute('data-ma-group') === currentFilter;
            item.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        var empty = document.getElementById('ma_empty');
        if (empty) empty.classList.toggle('d-none', visible > 0);
    }

    function prependActivity(a) {
        var list = document.getElementById('ma_list');
        if (list) {
            list.insertAdjacentHTML('afterbegin', feedItemHtml(a));
            var items = list.querySelectorAll('.ma-item');
            for (var i = 25; i < items.length; i++) items[i].remove();
            applyFilter();
        }
        // live row on the «تفاعلات الأعضاء» page itself
        var page = document.getElementById('ma_page_list');
        if (page) {
            var group = page.getAttribute('data-group') || '';
            if (!group || group === a.group) {
                var pageEmpty = document.getElementById('ma_page_empty');
                if (pageEmpty) pageEmpty.remove();
                page.insertAdjacentHTML('afterbegin', feedItemHtml(a).replace('class="ma-item', 'class="ma-item ma-item--page'));
            }
        }
    }

    function markRead(payload) {
        if (!readUrl) return Promise.resolve(null);
        var body = new FormData();
        Object.keys(payload || {}).forEach(function (k) { body.append(k, payload[k]); });
        return fetch(readUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: body,
            keepalive: true
        }).then(function (r) { return r.ok ? r.json() : null; })
          .then(function (data) { if (data && data.counts) applyCounts(data.counts); return data; })
          .catch(function () { return null; });
    }

    function bindActivityMenu() {
        document.addEventListener('click', function (e) {
            var tab = e.target.closest('[data-ma-filter]');
            if (tab) {
                e.preventDefault();
                e.stopPropagation();
                currentFilter = tab.getAttribute('data-ma-filter');
                document.querySelectorAll('[data-ma-filter]').forEach(function (t) {
                    var on = t === tab;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                applyFilter();
                return;
            }

            var readAll = e.target.closest('[data-ma-read-all]');
            if (readAll) {
                e.preventDefault();
                e.stopPropagation();
                var group = readAll.getAttribute('data-ma-read-all') || (currentFilter !== 'all' ? currentFilter : '');
                markRead(group ? { group: group } : {}).then(function (data) {
                    if (!data) return;
                    document.querySelectorAll('.ma-item.is-unread').forEach(function (item) {
                        if (!group || item.getAttribute('data-ma-group') === group) item.classList.remove('is-unread');
                    });
                    if (window.toastr) window.toastr.success(data.message || 'تم');
                });
                return;
            }

            var item = e.target.closest('.ma-item.is-unread');
            if (item) {
                item.classList.remove('is-unread');
                markRead({ id: item.getAttribute('data-ma-id') });
            }
        });
    }

    // ------------------------------------------------------------ init
    window.initAdminNotifications = function (config) {
        readUrl = config && config.activityReadUrl;
        csrf = (config && config.csrfToken) || '';
        bindActivityMenu();

        if (!window.Pusher || !config || !config.key) return;

        var pusher = new Pusher(config.key, {
            cluster: config.cluster,
            authEndpoint: config.authEndpoint,
            auth: { headers: { 'X-CSRF-TOKEN': config.csrfToken } }
        });

        var channel = pusher.subscribe('private-admin-notifications');

        channel.bind('new-course-registration', function (data) {
            bumpBadge('header_registrations_badge');
            bumpBadge('registrations_badge');
            toast({ title: 'تسجيل جديد في الدورة', message: (data && data.name) || 'تم استلام تسجيل جديد', icon: 'user', tone: 'success' });
            prependRegistration(data && data.name);
            playChime();
        });

        channel.bind('new-membership-request', function (data) {
            var badge = document.getElementById('sidebar_membership_badge');
            if (badge) setBadge('sidebar_membership_badge', (data && data.pending_count != null) ? data.pending_count : (parseInt(badge.textContent, 10) || 0) + 1);
            toast({
                title: 'طلب عضوية جديد',
                message: ((data && data.name) ? data.name : 'طلب جديد') + (data && data.email ? ' — ' + data.email : ''),
                icon: 'user',
                tone: 'info',
                url: (config && config.membershipUrl) || '/admin/membership-requests'
            });
            playChime();
            // Refresh table if admin is already on the membership page
            if (window.jQuery && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable('#membership_table')) {
                jQuery('#membership_table').DataTable().ajax.reload(null, false);
            }
        });

        channel.bind('new-media-purchase-request', function (data) {
            var badge = document.getElementById('sidebar_purchase_badge');
            if (badge) setBadge('sidebar_purchase_badge', (data && data.open_count != null) ? data.open_count : (parseInt(badge.textContent, 10) || 0) + 1);
            toast({
                title: 'طلب شراء محتوى',
                message: ((data && data.member_name) ? data.member_name + ' — ' : '') + ((data && data.media_title) || ''),
                icon: 'cart', tone: 'warning'
            });
            playChime();
        });

        channel.bind('media-activity', function (a) {
            if (!a) return;
            applyCounts(a.counts);
            prependActivity(a);
            if (readUrl) {
                toast({
                    title: a.title,
                    message: a.member_name + ' ' + a.label + ' «' + a.media_title + '»' + (a.excerpt ? ' — ' + a.excerpt : ''),
                    icon: TOAST_ICON[a.type] || 'bell',
                    tone: TOAST_TONE[a.type] || 'primary',
                    url: a.url
                });
                playChime();
            }
        });
    };
})();
