/**
 * Alwattan Digital Media — modal player (Plyr + hls.js), comments, likes,
 * favorites, saves and purchase requests.
 */
(function (window, document) {
    'use strict';

    var CFG = window.DigitalMediaConfig || {};
    var T = CFG.i18n || {};
    var BASE = (CFG.showUrl || '').replace(/\/$/, '');
    var FAV_KEY = 'alwattan_media_favorites';
    var currentId = null;
    var currentData = null;
    var plyrInstance = null;
    var hlsInstance = null;
    var lastFocus = null;
    var toastTimer = null;

    function $(sel, root) { return (root || document).querySelector(sel); }
    function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function csrfHeaders() {
        return {
            'X-CSRF-TOKEN': CFG.csrf || (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        };
    }

    function postJson(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: csrfHeaders(),
            credentials: 'same-origin',
            body: JSON.stringify(body || {})
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (data) {
                if (!r.ok) {
                    var err = new Error(data.message || 'error');
                    err.status = r.status;
                    throw err;
                }
                return data;
            });
        });
    }

    // ------------------------------------------------------------ toast
    function toast(message, tone, link) {
        var box = $('#dm-modal-toast');
        if (!box) return;
        clearTimeout(toastTimer);
        box.className = 'dm-toast is-' + (tone || 'info') + ' is-visible';
        box.innerHTML = '<span>' + escapeHtml(message) + '</span>' +
            (link ? ' <a href="' + escapeHtml(link.href) + '">' + escapeHtml(link.label) + '</a>' : '');
        toastTimer = setTimeout(function () { box.classList.remove('is-visible'); }, link ? 5200 : 2600);
    }

    function failed(err) {
        if (err && err.status === 403) {
            toast(T.membershipRequired, 'warn', { href: CFG.loginUrl, label: '→' });
        } else {
            toast(T.error, 'error');
        }
    }

    // ------------------------------------------------- guest favorites
    function getGuestFavs() {
        try { return JSON.parse(localStorage.getItem(FAV_KEY) || '[]'); } catch (e) { return []; }
    }
    function setGuestFavs(ids) {
        try { localStorage.setItem(FAV_KEY, JSON.stringify(ids)); } catch (e) { /* storage blocked */ }
    }
    function isGuestFav(id) {
        return getGuestFavs().indexOf(Number(id)) !== -1;
    }
    function toggleGuestFav(id) {
        id = Number(id);
        var ids = getGuestFavs();
        var i = ids.indexOf(id);
        if (i === -1) { ids.push(id); } else { ids.splice(i, 1); }
        setGuestFavs(ids);
        return ids.indexOf(id) !== -1;
    }

    function syncGuestFavorites() {
        if (!CFG.isMember) return;
        var ids = getGuestFavs();
        if (!ids.length) return;
        postJson(CFG.routes.syncFavorites, { ids: ids })
            .then(function () { setGuestFavs([]); })
            .catch(function () {});
    }

    // ------------------------------------------------------------ player
    function destroyPlayer() {
        if (plyrInstance) {
            try { plyrInstance.destroy(); } catch (e) {}
            plyrInstance = null;
        }
        if (hlsInstance) {
            try { hlsInstance.destroy(); } catch (e) {}
            hlsInstance = null;
        }
        var stage = $('#dm-player-stage');
        if (stage) {
            stage.innerHTML = '';
            stage.classList.remove('dm-modal__stage--audio', 'dm-modal__stage--embed', 'dm-modal__stage--portrait');
        }
    }

    function setupAntiTheft(stage) {
        if (!stage) return;
        stage.addEventListener('contextmenu', function (e) { e.preventDefault(); });
        stage.addEventListener('dragstart', function (e) { e.preventDefault(); });
    }

    function stageMessage(html) {
        var stage = $('#dm-player-stage');
        if (!stage) return;
        stage.classList.remove('dm-modal__stage--audio', 'dm-modal__stage--embed', 'dm-modal__stage--portrait');
        stage.innerHTML = '<div class="dm-audio-shell">' + html + '</div>';
    }

    // Audio layout: blurred cover backdrop, large cover with an equalizer, title + Plyr bar
    function audioShellHtml(poster, meta) {
        var cssUrl = String(poster || '').replace(/["'()\\\s]/g, encodeURIComponent);
        var mic = '<svg class="dm-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v1a7 7 0 0 0 14 0v-1M12 18v4M8 22h8"/></svg>';
        return '<div class="dm-audio">' +
            (cssUrl ? '<div class="dm-audio__bg" style="background-image:url(' + cssUrl + ')"></div>' : '') +
            '<div class="dm-audio__inner">' +
                '<div class="dm-audio__cover">' +
                    (poster ? '<img src="' + escapeHtml(poster) + '" alt="" oncontextmenu="return false" draggable="false">' : '') +
                    '<span class="dm-audio__eq" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>' +
                '</div>' +
                '<div class="dm-audio__body">' +
                    '<span class="dm-audio__kicker">' + mic + escapeHtml((meta && meta.category) || T.audio || '') + '</span>' +
                    '<h4 class="dm-audio__title">' + escapeHtml((meta && meta.title) || '') + '</h4>' +
                    '<div class="dm-audio__player" dir="ltr"><audio id="dm-media-el" playsinline controls crossorigin="anonymous"></audio></div>' +
                '</div>' +
            '</div>' +
        '</div>';
    }

    /**
     * hls.js tuned for a fast start: the first chunk is requested while the playlist is still
     * being read, playback begins on the light quality (no bandwidth measured yet → ~1 Mbps
     * assumed) and moves up automatically, never above the player's size; modest buffers so
     * the start isn't delayed by downloading far ahead.
     */
    /**
     * Starting bandwidth guess (bits/s) from the Network Information API (Chrome, Edge, Android;
     * Safari/Firefox fall back to a cautious default). Weak / Data-Saver connections start on the
     * lightest quality instead of waiting for a measurement.
     */
    function networkEstimate() {
        var c = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        if (!c) return 800000;
        // the connection type caps the guess; the measured downlink (when given) refines it
        var type = String(c.effectiveType || '');
        var cap = (type === 'slow-2g' || type === '2g') ? 250000 : (type === '3g' ? 700000 : 6000000);
        if (c.saveData) cap = Math.min(cap, 300000);
        var measured = c.downlink ? c.downlink * 1000000 * 0.7 : cap;
        return Math.max(150000, Math.min(cap, measured));
    }

    function retryPolicy(ttfb, total, timeouts, errors, maxDelay) {
        return {
            default: {
                maxTimeToFirstByteMs: ttfb,
                maxLoadTimeMs: total,
                timeoutRetry: { maxNumRetry: timeouts, retryDelayMs: 0, maxRetryDelayMs: 0 },
                errorRetry: { maxNumRetry: errors, retryDelayMs: 1000, maxRetryDelayMs: maxDelay, backoff: 'exponential' }
            }
        };
    }

    function fastStartHlsConfig() {
        var estimate = networkEstimate();
        var weak = estimate <= 600000;
        // Safari / Firefox don't tell the connection speed: start on the lightest quality (a
        // ~100 KB chunk) and let the player step up after measuring the first chunk
        var known = !!(navigator.connection || navigator.mozConnection || navigator.webkitConnection);
        return {
            enableWorker: true,
            lowLatencyMode: false,
            startFragPrefetch: true,
            capLevelToPlayerSize: true,
            abrEwmaDefaultEstimate: estimate,
            startLevel: (weak || !known) ? 0 : -1, // weak or unknown connection: the lightest quality right away
            // good connection: start straight at the quality the estimate allows, instead of a
            // first chunk in the lightest quality just to measure the bandwidth
            testBandwidth: estimate < 2000000,
            abrBandWidthFactor: 0.8,
            abrBandWidthUpFactor: 0.6,           // move up carefully: fewer stalls on shaky networks
            maxBufferLength: weak ? 30 : 20,     // weak: keep a bigger cushion once playing
            maxMaxBufferLength: 60,
            backBufferLength: 30,
            // a lost or slow request (common on weak mobile networks) is retried with growing
            // pauses instead of failing the whole video
            manifestLoadPolicy: retryPolicy(15000, 30000, 3, 4, 8000),
            playlistLoadPolicy: retryPolicy(15000, 30000, 3, 4, 8000),
            keyLoadPolicy: retryPolicy(10000, 20000, 3, 4, 8000),
            fragLoadPolicy: retryPolicy(15000, 60000, 4, 6, 10000),
            xhrSetup: function (xhr) { xhr.withCredentials = true; }
        };
    }

    /**
     * Keep playing through glitches: a fatal network error reloads (with growing pauses), a decode
     * error is recovered in place; `giveUp` is called only after those attempts.
     */
    function attachHlsRecovery(hls, giveUp) {
        var networkTries = 0;
        var mediaTries = 0;
        hls.on(Hls.Events.ERROR, function (evt, data) {
            if (!data || !data.fatal) return;
            if (data.type === Hls.ErrorTypes.NETWORK_ERROR && networkTries < 3) {
                networkTries++;
                setTimeout(function () { hls.startLoad(); }, 1500 * networkTries);
                return;
            }
            if (data.type === Hls.ErrorTypes.MEDIA_ERROR && mediaTries < 2) {
                mediaTries++;
                if (mediaTries === 2) hls.swapAudioCodec();
                hls.recoverMediaError();
                return;
            }
            if (giveUp) giveUp(data);
        });
    }

    window.dmFastStartHlsConfig = fastStartHlsConfig;
    window.dmHlsRecovery = attachHlsRecovery;
    window.dmNetworkEstimate = networkEstimate;

    // kind: 'hls' (default — encrypted playlist) or 'file' (original upload, encryption switched off)
    // external: the stream lives on another site (admin pasted a .m3u8 / .mp4 link)
    function mountHlsPlayer(playlistUrl, isAudio, poster, meta, kind, external) {
        var stage = $('#dm-player-stage');
        destroyPlayer();

        if (isAudio) {
            stage.classList.add('dm-modal__stage--audio');
            stage.innerHTML = audioShellHtml(poster, meta);
        } else {
            stage.innerHTML = '<video id="dm-media-el" playsinline controls crossorigin="anonymous" poster="' + escapeHtml(poster || '') + '"></video>';
        }

        setupAntiTheft(stage);
        var el = $('#dm-media-el');
        if (external) el.removeAttribute('crossorigin');

        var plyrOptions = isAudio
            ? {
                controls: ['rewind', 'play', 'fast-forward', 'progress', 'current-time', 'duration', 'mute', 'volume', 'settings'],
                settings: ['speed'],
                speed: { selected: 1, options: [0.75, 1, 1.25, 1.5, 2] },
                seekTime: 10,
                invertTime: false,
                keyboard: { focused: true, global: false }
            }
            : {
                controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'fullscreen'],
                hideControls: false,
                keyboard: { focused: true, global: false }
            };

        if (isAudio) {
            var shell = stage.querySelector('.dm-audio');
            ['play', 'playing'].forEach(function (ev) { el.addEventListener(ev, function () { shell.classList.add('is-playing'); }); });
            ['pause', 'ended', 'waiting'].forEach(function (ev) { el.addEventListener(ev, function () { shell.classList.remove('is-playing'); }); });
        }

        // the visitor clicked to watch: start as soon as the first chunk is in (if the browser
        // refuses autoplay, Plyr's play button is there as before)
        function startNow() {
            var p = el.play();
            if (p && p.catch) p.catch(function () {});
        }

        if (kind === 'file') {
            el.preload = 'auto';
            el.src = playlistUrl;
            plyrInstance = new Plyr(el, plyrOptions);
            startNow();
        } else if (window.Hls && Hls.isSupported()) {
            var hlsCfg = fastStartHlsConfig();
            if (external) delete hlsCfg.xhrSetup; // a foreign server would refuse credentialed requests
            hlsInstance = new Hls(hlsCfg);
            attachHlsRecovery(hlsInstance, function () {
                destroyPlayer();
                stageMessage('<p>' + escapeHtml(T.error || '') + '</p>');
            });
            hlsInstance.loadSource(playlistUrl);
            hlsInstance.attachMedia(el);
            hlsInstance.on(Hls.Events.MANIFEST_PARSED, function () {
                plyrInstance = new Plyr(el, plyrOptions);
                startNow();
            });
        } else if (el.canPlayType('application/vnd.apple.mpegurl')) {
            el.src = playlistUrl;
            plyrInstance = new Plyr(el, plyrOptions);
            startNow();
        } else {
            stageMessage('<p>HLS not supported in this browser</p>');
        }

        try {
            Object.defineProperty(el, 'currentSrc', { get: function () { return ''; } });
        } catch (e) {}
    }

    function cssBg(url) {
        return String(url || '').replace(/["'()\\\s]/g, encodeURIComponent);
    }

    /** Player URL with "start playing now" for the platforms that understand it. */
    function embedAutoplay(url, provider) {
        var sep = url.indexOf('?') === -1 ? '?' : '&';
        if (provider === 'youtube') return url + sep + 'autoplay=1&playsinline=1&modestbranding=1';
        if (provider === 'vimeo') return url + sep + 'autoplay=1&playsinline=1&dnt=1';
        return url;
    }

    /**
     * External link played inside the modal's own frame (YouTube, Vimeo, Facebook videos /
     * reels, Instagram, TikTok, X, Drive…). Vertical clips (reels / shorts) get a vertical frame
     * centred over a blurred cover instead of a squeezed 16:9 box.
     * ext: {url, provider, orientation} (string accepted for older payloads)
     */
    function mountEmbed(ext, poster, title) {
        if (typeof ext === 'string') ext = { url: ext, provider: null, orientation: 'landscape' };
        var stage = $('#dm-player-stage');
        destroyPlayer();
        var portrait = ext.orientation === 'portrait';
        stage.classList.add('dm-modal__stage--embed');
        stage.classList.toggle('dm-modal__stage--portrait', portrait);

        var bg = cssBg(poster);
        stage.innerHTML =
            (bg ? '<div class="dm-embed__ambient" style="background-image:url(' + bg + ')" aria-hidden="true"></div>' : '') +
            '<div class="dm-embed' + (portrait ? ' dm-embed--portrait' : '') + ' dm-embed--' + escapeHtml(ext.provider || 'web') + '">' +
                '<span class="dm-spinner dm-embed__spinner" aria-hidden="true"></span>' +
                '<iframe title="' + escapeHtml(title || '') + '" allowfullscreen ' +
                    'allow="autoplay; encrypted-media; fullscreen; picture-in-picture; clipboard-write; web-share" ' +
                    'referrerpolicy="strict-origin-when-cross-origin"></iframe>' +
            '</div>';
        setupAntiTheft(stage);

        var box = stage.querySelector('.dm-embed');
        var frame = box.querySelector('iframe');
        var url = embedAutoplay(ext.url, ext.provider);
        if (ext.provider === 'facebook') {
            // Facebook's player lays itself out for the size it is told: give it the real frame size
            var r = frame.getBoundingClientRect();
            var w = Math.round(r.width) || (portrait ? 360 : 960);
            var h = Math.round(r.height) || Math.round(portrait ? w * 16 / 9 : w * 9 / 16);
            url += '&width=' + w + '&height=' + h;
        }
        frame.addEventListener('load', function () { box.classList.add('is-loaded'); });
        frame.src = url;
    }

    /** Last resort: a link no platform player can show — keep the visitor here, offer the source. */
    function mountExternalLink(url, poster) {
        var stage = $('#dm-player-stage');
        destroyPlayer();
        var host = '';
        try { host = new URL(url).hostname.replace(/^www\./, ''); } catch (e) {}
        var bg = cssBg(poster);
        stage.classList.add('dm-modal__stage--embed');
        stage.innerHTML =
            (bg ? '<div class="dm-embed__ambient" style="background-image:url(' + bg + ')" aria-hidden="true"></div>' : '') +
            '<div class="dm-embed dm-embed--link">' +
                '<div class="dm-embed__link">' +
                    '<p>' + escapeHtml(T.externalUnembeddable || 'This link cannot be played inside the site') + '</p>' +
                    (host ? '<small>' + escapeHtml((T.externalSource || 'Source') + ': ' + host) + '</small>' : '') +
                    '<a class="dm-btn dm-btn--primary" href="' + escapeHtml(url) + '" target="_blank" rel="noopener">' +
                        escapeHtml(T.externalOpen || 'Watch on the original site') + '</a>' +
                '</div>' +
            '</div>';
    }

    // ------------------------------------------------------------ modal
    function openModal() {
        var modal = $('#dm-player-modal');
        if (!modal) return;
        lastFocus = document.activeElement;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var close = $('.dm-modal__close', modal);
        if (close) setTimeout(function () { close.focus(); }, 30);
    }

    function closeModal() {
        var modal = $('#dm-player-modal');
        if (!modal || !modal.classList.contains('is-open')) return;
        destroyPlayer();
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        currentId = null;
        currentData = null;
        togglePurchase(false);
        toggleShare(false);
        resetReply();
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    // ------------------------------------------------ toggles (fav / save)
    function paintToggle(kind, id, on) {
        var sel = kind === 'fav' ? '.dm-fav-btn' : '.dm-save-btn';
        $all(sel + '[data-media-id="' + id + '"]').forEach(function (el) {
            el.classList.toggle('is-active', on);
            el.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        if (Number(id) === Number(currentId)) {
            var btn = $(kind === 'fav' ? '#dm-modal-fav' : '#dm-modal-save');
            if (!btn) return;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            var label = $('.dm-action__label', btn);
            if (label) label.textContent = label.getAttribute(on ? 'data-on' : 'data-off');
        }
    }

    function pop(id, kind) {
        var sel = kind === 'fav' ? '.dm-fav-btn, #dm-modal-fav' : '.dm-save-btn, #dm-modal-save';
        $all(sel).forEach(function (el) {
            if (el.id || el.getAttribute('data-media-id') === String(id)) {
                el.classList.remove('is-pop');
                void el.offsetWidth;
                el.classList.add('is-pop');
            }
        });
    }

    function setFavCount(n) {
        var el = $('#dm-fav-count');
        if (el) el.textContent = String(Math.max(0, n || 0));
    }

    function handleFavorite(id) {
        if (!id) return;
        if (!CFG.isMember) {
            var on = toggleGuestFav(id);
            paintToggle('fav', id, on);
            if (on) pop(id, 'fav');
            if (Number(id) === Number(currentId)) toast(on ? T.favoriteAdded : T.favoriteRemoved, on ? 'success' : 'info');
            return;
        }
        postJson(BASE + '/' + id + '/favorite').then(function (data) {
            paintToggle('fav', id, !!data.favorited);
            if (data.favorited) pop(id, 'fav');
            if (Number(id) === Number(currentId)) {
                if (data.favorites_count != null) setFavCount(data.favorites_count);
                toast(data.favorited ? T.favoriteAdded : T.favoriteRemoved, data.favorited ? 'success' : 'info');
            }
        }).catch(failed);
    }

    function handleSave(id) {
        if (!id) return;
        if (!CFG.isMember) {
            toast(T.saveRequiresLogin, 'warn', { href: CFG.loginUrl, label: '→' });
            return;
        }
        postJson(BASE + '/' + id + '/save').then(function (data) {
            paintToggle('save', id, !!data.saved);
            if (data.saved) pop(id, 'save');
            if (Number(id) === Number(currentId)) toast(data.saved ? T.saveAdded : T.saveRemoved, data.saved ? 'success' : 'info');
        }).catch(failed);
    }

    function paintGuestHearts() {
        if (CFG.isMember) return;
        getGuestFavs().forEach(function (id) { paintToggle('fav', id, true); });
    }

    // --------------------------------------------------------- comments
    function setCommentsCount(n) {
        n = Math.max(0, n || 0);
        ['#dm-comments-count', '#dm-comments-count-head'].forEach(function (sel) {
            var el = $(sel);
            if (el) el.textContent = String(n);
        });
        var empty = $('#dm-comments-empty');
        if (empty) empty.classList.toggle('d-none', n > 0);
    }

    function commentHtml(c, isReply) {
        var replies = (c.replies || []).map(function (r) { return commentHtml(r, true); }).join('');
        var heart = '<svg class="dm-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="dm-fill" d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>';
        return (
            '<div class="dm-comment' + (isReply ? ' dm-comment--reply' : '') + '" data-comment-id="' + escapeHtml(c.id) + '">' +
                '<span class="dm-avatar' + (c.is_mine ? ' dm-avatar--me' : '') + '" aria-hidden="true">' + escapeHtml(c.member_initial || '•') + '</span>' +
                '<div class="dm-comment__main">' +
                    '<div class="dm-comment__bubble">' +
                        '<div class="dm-comment__head">' +
                            '<b>' + escapeHtml(c.member_name) + '</b>' +
                            (c.is_mine ? '<span class="dm-comment__you">' + escapeHtml(T.you) + '</span>' : '') +
                            '<time>' + escapeHtml(c.created_at || '') + '</time>' +
                        '</div>' +
                        '<p class="dm-comment__body">' + escapeHtml(c.body) + '</p>' +
                    '</div>' +
                    '<div class="dm-comment__actions">' +
                        '<button type="button" class="dm-link-btn' + (c.liked ? ' is-active' : '') + '" data-like-comment="' + escapeHtml(c.id) + '" aria-pressed="' + (c.liked ? 'true' : 'false') + '">' +
                            heart + '<span>' + (c.likes_count || 0) + '</span>' +
                        '</button>' +
                        (CFG.isMember && !isReply
                            ? '<button type="button" class="dm-link-btn" data-reply-to="' + escapeHtml(c.id) + '" data-reply-name="' + escapeHtml(c.member_name) + '">' + escapeHtml(T.reply || 'Reply') + '</button>'
                            : '') +
                    '</div>' +
                    (replies ? '<div class="dm-comment__replies">' + replies + '</div>' : '') +
                '</div>' +
            '</div>'
        );
    }

    function renderComments(list) {
        var box = $('#dm-comments-list');
        if (!box) return;
        box.innerHTML = (list || []).map(function (c) { return commentHtml(c, false); }).join('');
    }

    function resetReply() {
        var to = $('#dm-reply-to');
        if (to) to.value = '';
        var label = $('#dm-reply-label');
        if (label) label.classList.add('d-none');
    }

    function updateSendState() {
        var body = $('#dm-comment-body');
        var send = $('.dm-compose__send');
        if (body && send) send.disabled = !body.value.trim();
    }

    function togglePurchase(open) {
        var box = $('#dm-purchase-box');
        var btn = $('#dm-modal-buy');
        if (!box) return;
        box.classList.toggle('d-none', !open);
        if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            var note = $('#dm-purchase-note');
            if (note) note.focus();
        }
    }

    // ------------------------------------------------------------ share
    var SHARE_POPUP = { facebook: 1, x: 1, linkedin: 1 };

    function shareInfo(data) {
        data = data || currentData || {};
        var url = data.share_url || (BASE + '?media=' + (data.id || currentId));
        var title = data.title || document.title;
        var text = CFG.siteName ? title + ' | ' + CFG.siteName : title;
        return { url: url, title: title, text: text };
    }

    function shareLinks(info) {
        var enc = encodeURIComponent;
        return {
            whatsapp: 'https://wa.me/?text=' + enc(info.text + '\n' + info.url),
            facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + enc(info.url),
            x: 'https://twitter.com/intent/tweet?text=' + enc(info.text) + '&url=' + enc(info.url),
            telegram: 'https://t.me/share/url?url=' + enc(info.url) + '&text=' + enc(info.text),
            linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url=' + enc(info.url),
            email: 'mailto:?subject=' + enc(info.title) + '&body=' + enc(info.text + '\n\n' + info.url)
        };
    }

    function buildShare(data) {
        var info = shareInfo(data);
        var links = shareLinks(info);
        $all('#dm-share [data-share]').forEach(function (el) {
            var key = el.getAttribute('data-share');
            if (links[key]) el.setAttribute('href', links[key]);
        });
        var input = $('#dm-share-url');
        if (input) input.value = info.url;
        var native = $('#dm-share [data-share="native"]');
        if (native) native.classList.toggle('d-none', !navigator.share);
        toggleShare(false);
    }

    function toggleShare(open) {
        var box = $('#dm-share');
        var btn = $('#dm-modal-share');
        if (!box) return;
        box.classList.toggle('d-none', !open);
        if (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.classList.toggle('is-active', !!open);
        }
    }

    function nativeShare() {
        var info = shareInfo();
        return navigator.share({ title: info.title, text: info.text, url: info.url }).catch(function () {});
    }

    function copyText(text, done) {
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.cssText = 'position:fixed;top:-1000px;opacity:0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (e) { /* user can copy manually */ }
            document.body.removeChild(ta);
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(fallback);
        } else {
            fallback();
        }
    }

    function copyShareLink() {
        copyText(shareInfo().url, function () { toast(T.linkCopied, 'success'); });
    }

    // ---- share popover for media cards (sidebar + grid) ----
    var pop = null;
    var popBtn = null;
    var popInfo = null;
    var POP_ITEMS = [
        ['whatsapp', '<i class="fa fa-whatsapp" aria-hidden="true"></i>', 'WhatsApp'],
        ['facebook', '<i class="fa fa-facebook" aria-hidden="true"></i>', 'Facebook'],
        ['x', '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M18.9 2H22l-6.77 7.74L23.2 22h-6.25l-4.9-6.4L6.45 22H3.33l7.24-8.28L2.9 2h6.4l4.43 5.86L18.9 2zm-1.1 18.1h1.73L8.3 3.8H6.45L17.8 20.1z"/></svg>', 'X'],
        ['telegram', '<i class="fa fa-telegram" aria-hidden="true"></i>', 'Telegram'],
        ['linkedin', '<i class="fa fa-linkedin" aria-hidden="true"></i>', 'LinkedIn'],
        ['email', '<i class="fa fa-envelope-o" aria-hidden="true"></i>', T.email || 'Email']
    ];

    function ensurePop() {
        if (pop) return pop;
        pop = document.createElement('div');
        pop.className = 'dm-sharepop';
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', T.share || 'Share');
        pop.innerHTML =
            '<div class="dm-sharepop__title">' + escapeHtml(T.share || 'Share') + '</div>' +
            '<div class="dm-sharepop__grid">' +
                POP_ITEMS.map(function (it) {
                    return '<a class="dm-sharepop__btn dm-share__btn--' + it[0] + '" data-pop-share="' + it[0] + '" href="#" target="_blank" rel="noopener">' +
                        '<span class="dm-sharepop__icon">' + it[1] + '</span><span class="dm-sharepop__label">' + escapeHtml(it[2]) + '</span></a>';
                }).join('') +
            '</div>' +
            '<button type="button" class="dm-sharepop__copy" data-pop-copy><i class="fa fa-link" aria-hidden="true"></i><span>' + escapeHtml(T.copyLink || 'Copy link') + '</span></button>';
        document.body.appendChild(pop);
        return pop;
    }

    function closePop() {
        if (!pop || !pop.classList.contains('is-open')) return;
        pop.classList.remove('is-open');
        if (popBtn) {
            popBtn.setAttribute('aria-expanded', 'false');
            popBtn.classList.remove('is-active');
        }
        popBtn = null;
    }

    function openPop(btn) {
        var el = ensurePop();
        popInfo = {
            url: btn.getAttribute('data-share-url'),
            title: btn.getAttribute('data-share-title') || document.title
        };
        popInfo.text = CFG.siteName ? popInfo.title + ' | ' + CFG.siteName : popInfo.title;
        var links = shareLinks(popInfo);
        $all('[data-pop-share]', el).forEach(function (a) { a.setAttribute('href', links[a.getAttribute('data-pop-share')]); });
        var copyLabel = $('[data-pop-copy] span', el);
        if (copyLabel) copyLabel.textContent = T.copyLink || 'Copy link';

        el.classList.add('is-open');
        var r = btn.getBoundingClientRect();
        var w = el.offsetWidth;
        var h = el.offsetHeight;
        var left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
        // side with more room, then clamp so it never leaves the viewport
        var spaceBelow = window.innerHeight - r.bottom - 10;
        var spaceAbove = r.top - 10;
        var below = spaceBelow >= h || spaceBelow >= spaceAbove;
        var top = below ? r.bottom + 10 : r.top - h - 10;
        top = Math.max(8, Math.min(top, window.innerHeight - h - 8));
        el.classList.toggle('is-above', !below);
        el.style.left = (left + window.scrollX) + 'px';
        el.style.top = (top + window.scrollY) + 'px';
        el.style.setProperty('--dm-arrow-x', (r.left + r.width / 2 - left) + 'px');

        popBtn = btn;
        btn.setAttribute('aria-expanded', 'true');
        btn.classList.add('is-active');
        var first = $('[data-pop-share]', el);
        if (first) first.focus({ preventScroll: true });
    }

    // -------------------------------------------------------- fill modal
    function fillModal(data) {
        currentData = data;
        $('#dm-modal-title').textContent = data.title || '';
        var type = $('#dm-modal-type');
        type.textContent = data.category || '';
        type.classList.toggle('d-none', !data.category);
        type.classList.toggle('is-live', data.category_type === 'live');
        var desc = String(data.description || '').trim();
        $('#dm-modal-desc').textContent = desc;
        $('#dm-modal-desc').classList.toggle('d-none', !desc);

        var views = $('#dm-modal-views');
        if (views) views.textContent = Number(data.views_count || 0).toLocaleString('en-US');
        var tags = $('#dm-modal-tags');
        if (tags) {
            tags.innerHTML = (data.tags || []).map(function (t) {
                return '<a href="' + escapeHtml(BASE + '?tag=' + encodeURIComponent(t.slug)) + '">#' + escapeHtml(t.name) + '</a>';
            }).join('');
        }

        var buy = $('#dm-modal-buy');
        if (buy) buy.classList.toggle('d-none', !data.is_purchasable);

        var guest = $('#dm-guest-prompt');
        var form = $('#dm-comment-form');
        if (guest) guest.classList.toggle('d-none', !!data.is_member);
        if (form) form.classList.toggle('d-none', !data.is_member);
        if (!data.is_member) {
            var login = $('#dm-login-link');
            if (login && data.login_url) login.href = data.login_url;
            var reg = $('#dm-register-link');
            if (reg && data.register_url) reg.href = data.register_url;
        }

        paintToggle('fav', data.id, data.is_member ? !!data.favorited : isGuestFav(data.id));
        paintToggle('save', data.id, !!data.saved);
        setFavCount(data.favorites_count);
        renderComments(data.comments || []);
        setCommentsCount(data.comments_count != null ? data.comments_count : (data.comments || []).length);

        buildShare(data);
        var dialog = $('.dm-modal__dialog');
        if (dialog) dialog.classList.toggle('is-audio', data.media_type === 'audio');

        var meta = { title: data.title, category: data.category };
        if (data.source_type === 'upload' && data.stream && data.stream.playlist) {
            mountHlsPlayer(data.stream.playlist, data.media_type === 'audio', data.thumbnail, meta);
        } else if (data.source_type === 'upload' && data.stream && data.stream.file) {
            mountHlsPlayer(data.stream.file, data.media_type === 'audio', data.thumbnail, meta, 'file');
        } else if (data.external && data.external.kind === 'embed') {
            mountEmbed(data.external, data.thumbnail, data.title);
        } else if (data.external && (data.external.kind === 'hls' || data.external.kind === 'file')) {
            var extAudio = data.media_type === 'audio' || /^audio\//.test(data.external.mime || '');
            mountHlsPlayer(data.external.url, extAudio, data.thumbnail, meta, data.external.kind === 'file' ? 'file' : 'hls', true);
        } else if (data.embed_url && data.embed_url !== data.external_url) {
            mountEmbed(data.embed_url, data.thumbnail, data.title);
        } else if (data.external_url) {
            if (/\.(m3u8)(\?|$)/i.test(data.external_url)) {
                mountHlsPlayer(data.external_url, data.media_type === 'audio', data.thumbnail, meta, 'hls', true);
            } else {
                mountExternalLink(data.external_url, data.thumbnail);
            }
        } else {
            stageMessage('<p>No media source</p>');
        }
    }

    function loadMedia(id, opts) {
        currentId = id;
        openModal();
        stageMessage('<span class="dm-spinner" aria-hidden="true"></span><p>' + escapeHtml(T.loading || '…') + '</p>');
        fetch(BASE + '/' + id, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('fail'); return r.json(); })
            .then(function (data) {
                fillModal(data);
                if (opts && opts.scrollToComments) scrollToComments(false);
            })
            .catch(function () { stageMessage('<p>' + escapeHtml(T.error) + '</p>'); });
    }

    function scrollToComments(focus) {
        var section = $('#dm-comments');
        var dialog = $('.dm-modal__dialog');
        if (!section || !dialog) return;
        dialog.scrollTo({ top: section.offsetTop - 12, behavior: 'smooth' });
        if (focus) {
            var body = $('#dm-comment-body');
            if (body && !$('#dm-comment-form').classList.contains('d-none')) setTimeout(function () { body.focus({ preventScroll: true }); }, 350);
        }
    }

    // ---------------------------------------------------------- events
    function bindUi() {
        document.addEventListener('click', function (e) {
            var cardShare = e.target.closest('.dm-card-share');
            if (cardShare) {
                e.preventDefault();
                var coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
                if (navigator.share && coarse) {
                    var t = cardShare.getAttribute('data-share-title') || document.title;
                    navigator.share({ title: t, text: CFG.siteName ? t + ' | ' + CFG.siteName : t, url: cardShare.getAttribute('data-share-url') }).catch(function () {});
                } else if (popBtn === cardShare) {
                    closePop();
                } else {
                    closePop();
                    openPop(cardShare);
                }
                return;
            }

            if (pop && pop.contains(e.target)) {
                var popLink = e.target.closest('[data-pop-share]');
                if (popLink && SHARE_POPUP[popLink.getAttribute('data-pop-share')]) {
                    e.preventDefault();
                    window.open(popLink.getAttribute('href'), 'dmShare', 'width=640,height=580,noopener');
                    closePop();
                } else if (popLink) {
                    closePop();
                } else if (e.target.closest('[data-pop-copy]') && popInfo) {
                    var label = $('[data-pop-copy] span', pop);
                    copyText(popInfo.url, function () { if (label) label.textContent = '✓ ' + (T.linkCopied || 'Copied'); });
                }
                return;
            }
            closePop();

            var openBtn = e.target.closest('.dm-open-player');
            if (openBtn) {
                e.preventDefault();
                loadMedia(openBtn.getAttribute('data-media-id'));
                return;
            }

            var favCard = e.target.closest('.dm-fav-btn');
            if (favCard) {
                e.preventDefault();
                handleFavorite(favCard.getAttribute('data-media-id'));
                return;
            }

            var saveCard = e.target.closest('.dm-save-btn');
            if (saveCard) {
                e.preventDefault();
                handleSave(saveCard.getAttribute('data-media-id'));
                return;
            }

            if (e.target.closest('[data-dm-close]')) {
                closeModal();
                return;
            }

            var tab = e.target.closest('.dm-tab');
            if (tab) {
                var type = tab.getAttribute('data-dm-tab');
                $all('.dm-tab').forEach(function (t) {
                    t.classList.toggle('is-active', t === tab);
                    t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
                });
                $all('.dm-panel').forEach(function (p) {
                    p.classList.toggle('is-active', p.getAttribute('data-dm-panel') === type);
                });
                return;
            }

            if (e.target.closest('#dm-modal-share')) {
                // phones: the system share sheet; desktop: our panel (it also offers the sheet if supported)
                var coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
                if (navigator.share && coarse) {
                    nativeShare();
                } else {
                    toggleShare($('#dm-share').classList.contains('d-none'));
                }
                return;
            }

            var shareEl = e.target.closest('#dm-share [data-share]');
            if (shareEl) {
                var kind = shareEl.getAttribute('data-share');
                if (kind === 'copy') { e.preventDefault(); copyShareLink(); return; }
                if (kind === 'native') { e.preventDefault(); nativeShare(); return; }
                if (SHARE_POPUP[kind]) {
                    e.preventDefault();
                    window.open(shareEl.getAttribute('href'), 'dmShare', 'width=640,height=580,noopener');
                }
                return;
            }

            if (e.target.closest('#dm-modal-fav')) { handleFavorite(currentId); return; }
            if (e.target.closest('#dm-modal-save')) { handleSave(currentId); return; }
            if (e.target.closest('#dm-modal-comments')) { scrollToComments(true); return; }

            if (e.target.closest('#dm-modal-buy')) {
                if (!CFG.isMember) { toast(T.membershipRequired, 'warn', { href: CFG.loginUrl, label: '→' }); return; }
                togglePurchase($('#dm-purchase-box').classList.contains('d-none'));
                return;
            }
            if (e.target.closest('#dm-purchase-cancel')) { togglePurchase(false); return; }

            if (e.target.closest('#dm-purchase-submit')) {
                if (!CFG.isMember || !currentId) return;
                var submit = $('#dm-purchase-submit');
                submit.disabled = true;
                postJson(BASE + '/' + currentId + '/purchase', { member_note: ($('#dm-purchase-note') || {}).value || '' })
                    .then(function () {
                        toast(T.purchaseSent, 'success');
                        $('#dm-purchase-note').value = '';
                        togglePurchase(false);
                    })
                    .catch(failed)
                    .then(function () { submit.disabled = false; });
                return;
            }

            var likeBtn = e.target.closest('[data-like-comment]');
            if (likeBtn) {
                if (!CFG.isMember) { toast(T.membershipRequired, 'warn', { href: CFG.loginUrl, label: '→' }); return; }
                var cid = likeBtn.getAttribute('data-like-comment');
                postJson(BASE + '/comments/' + cid + '/like').then(function (data) {
                    likeBtn.classList.toggle('is-active', !!data.liked);
                    likeBtn.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
                    var n = $('span', likeBtn);
                    if (n) n.textContent = data.likes_count;
                    if (data.liked) {
                        likeBtn.classList.remove('is-pop');
                        void likeBtn.offsetWidth;
                        likeBtn.classList.add('is-pop');
                    }
                }).catch(failed);
                return;
            }

            var replyBtn = e.target.closest('[data-reply-to]');
            if (replyBtn) {
                $('#dm-reply-to').value = replyBtn.getAttribute('data-reply-to');
                $('#dm-reply-text').textContent = (T.replyingTo || T.reply) + ' ' + replyBtn.getAttribute('data-reply-name');
                $('#dm-reply-label').classList.remove('d-none');
                scrollToComments(true);
                return;
            }

            if (e.target.closest('#dm-reply-cancel')) { resetReply(); }
        });

        var body = $('#dm-comment-body');
        if (body) {
            body.addEventListener('input', function () {
                updateSendState();
                body.style.height = 'auto';
                body.style.height = Math.min(body.scrollHeight, 180) + 'px';
            });
            body.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                    e.preventDefault();
                    $('#dm-comment-form').requestSubmit ? $('#dm-comment-form').requestSubmit() : $('#dm-comment-form').dispatchEvent(new Event('submit'));
                }
            });
        }

        var form = $('#dm-comment-form');
        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!CFG.isMember || !currentId) return;
                var text = (body.value || '').trim();
                if (!text) return;
                var parent = $('#dm-reply-to').value || '';
                var send = $('.dm-compose__send');
                send.disabled = true;
                send.classList.add('is-loading');

                postJson(BASE + '/' + currentId + '/comment', { body: text, parent_id: parent || null })
                    .then(function (data) {
                        body.value = '';
                        body.style.height = '';
                        resetReply();
                        if (data.comment) {
                            if (parent) {
                                var host = $('.dm-comment[data-comment-id="' + parent + '"] > .dm-comment__main');
                                if (host) {
                                    var replies = $('.dm-comment__replies', host);
                                    if (!replies) {
                                        host.insertAdjacentHTML('beforeend', '<div class="dm-comment__replies"></div>');
                                        replies = $('.dm-comment__replies', host);
                                    }
                                    replies.insertAdjacentHTML('beforeend', commentHtml(data.comment, true));
                                    replies.lastElementChild.classList.add('is-new');
                                }
                            } else {
                                $('#dm-comments-list').insertAdjacentHTML('afterbegin', commentHtml(data.comment, false));
                                $('#dm-comments-list').firstElementChild.classList.add('is-new');
                            }
                        }
                        if (data.comments_count != null) setCommentsCount(data.comments_count);
                        toast(T.commentSent, 'success');
                    })
                    .catch(failed)
                    .then(function () {
                        send.classList.remove('is-loading');
                        updateSendState();
                    });
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (pop && pop.classList.contains('is-open')) {
                    var back = popBtn;
                    closePop();
                    if (back) back.focus();
                    return;
                }
                closeModal();
            }
        });
    }

    // Deep link: ?media=ID opens that item (used by notification links).
    function openFromQuery() {
        var match = /[?&]media=(\d+)/.exec(window.location.search);
        if (match) loadMedia(match[1], { scrollToComments: true });
    }

    function init() {
        if (!$('#dm-player-modal')) return;
        bindUi();
        window.addEventListener('resize', closePop);
        window.addEventListener('scroll', closePop, { passive: true });
        paintGuestHearts();
        syncGuestFavorites();
        openFromQuery();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
