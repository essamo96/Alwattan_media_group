/* ==========================================================================
   Unified homepage hero (#section-hero.hero-unified): digital-media video slides
   followed by the original hero slides, as ONE slider in the hero's own place.

   Sequence: video 1 … video N → original 1 … original M → video 1 (loop).
   - The original slides keep their exact markup/CSS (hero-slider.css): this file only
     toggles their .is-active classes, like hero-slider.js does (which steps aside here).
   - While a video plays (muted autoplay preview or the visitor's own viewing) the
     slider does not auto-advance; when the video ends it moves to the next slide.
   - Leaving a video slide pauses its video (position kept for when the visitor returns).
   - Nothing is downloaded up front: the playable source (encrypted HLS, original file or
     external link embed — decided server-side by the encryption setting) is fetched from
     /digital-media/{id}/source only when a slide plays.
   - External links (YouTube, Vimeo, Facebook videos / reels, Instagram, TikTok, X…) play in the
     slide's own frame; vertical clips (reels / shorts) get a vertical frame. Players without a
     remote-control API (Facebook, Instagram, TikTok…) only start on the visitor's click (no
     muted preview) and are removed — not left playing — when the visitor pauses or leaves.
   ========================================================================== */
(function (window, document) {
    'use strict';

    var root = document.querySelector('#section-hero.hero-unified');
    if (!root) return;

    var videoSlides = Array.prototype.slice.call(root.querySelectorAll('.hvs__slide'));
    var oldImgs = Array.prototype.slice.call(root.querySelectorAll('.jarallax-img'));
    var oldTexts = Array.prototype.slice.call(root.querySelectorAll('.hero-text-slide'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-hero-go]'));

    var V = videoSlides.length;
    var OLD = Math.max(oldImgs.length, oldTexts.length);
    var TOTAL = V + OLD;
    if (!V) return;

    var OLD_INTERVAL = 6000;   // same as hero-slider.js
    var VIDEO_INTERVAL = 8000; // a video slide nobody plays stays a little longer
    var SOURCE_TTL = 4 * 60 * 1000; // re-fetch signed sources older than this

    var rtl = (document.documentElement.getAttribute('dir') || '').toLowerCase() === 'rtl';
    var base = root.getAttribute('data-source-base');
    var labels = {
        play: root.getAttribute('data-label-play') || 'Play',
        pause: root.getAttribute('data-label-pause') || 'Pause',
        unmute: root.getAttribute('data-label-unmute') || 'Unmute',
        mute: root.getAttribute('data-label-mute') || 'Mute'
    };
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var saveData = !!(navigator.connection && navigator.connection.saveData);
    // weak connection (2G/3G): no muted autoplay previews eating the visitor's bandwidth
    var weakNetwork = (window.dmNetworkEstimate ? window.dmNetworkEstimate() : 800000) <= 600000;
    var autoplay = root.getAttribute('data-mode') === 'autoplay_muted' && !reduceMotion && !saveData && !weakNetwork;

    var current = 0;
    var timer = null;
    var hold = false;        // keyboard focus inside the slider controls
    var inView = true;
    var players = {};        // video index -> player state
    var sourceCache = {};    // media id -> {data, at}
    var counted = {};        // media ids whose view was counted this page load

    function isVideo(n) { return n < V; }
    function mediaId(i) { return videoSlides[i].getAttribute('data-media-id'); }

    // ------------------------------------------------------------ sources
    function fetchSource(i, count) {
        var id = mediaId(i);
        // the page carries a signed source for uploaded videos: no request at all, as long as it
        // is still comfortably valid (otherwise the endpoint gives a fresh one)
        var inline = videoSlides[i].getAttribute('data-source');
        if (inline && !sourceCache[id]) {
            videoSlides[i].removeAttribute('data-source');
            try {
                var data = JSON.parse(inline);
                if (data && data.url && (!data.expires || data.expires * 1000 - Date.now() > 60000)) {
                    sourceCache[id] = { data: data, at: Date.now() };
                }
            } catch (e) {}
        }
        var cached = sourceCache[id];
        if (cached && Date.now() - cached.at < SOURCE_TTL) {
            if (count) countView(id);
            return Promise.resolve(cached.data);
        }
        if (count) counted[id] = true;
        return fetch(base + '/' + id + '/source' + (count ? '?count=1' : ''), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            if (!r.ok) throw new Error('source');
            return r.json();
        }).then(function (data) {
            sourceCache[id] = { data: data, at: Date.now() };
            return data;
        });
    }

    function countView(id) {
        if (counted[id]) return;
        counted[id] = true;
        fetch(base + '/' + id + '/source?count=1', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).catch(function () {});
    }

    /** Hand over to the site's modal player (digital-media.js) when inline playback is impossible. */
    function openModal(i) {
        if (!document.getElementById('dm-player-modal')) {
            var more = videoSlides[i].querySelector('.hvs-btn--ghost');
            if (more) window.location.href = more.href;
            return;
        }
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'dm-open-player';
        b.hidden = true;
        b.setAttribute('data-media-id', mediaId(i));
        root.appendChild(b);
        b.click();
        b.remove();
    }

    // ------------------------------------------------------------ painting
    function setLoading(i, on) { videoSlides[i].classList.toggle('is-loading', !!on); }

    // "is-playing" (pause icon / label) reflects the visitor's own viewing, not a muted preview
    function paintPlaying(i) {
        var slide = videoSlides[i];
        var st = players[i];
        var playing = !!(st && st.user && st.playing);
        slide.classList.toggle('is-playing', playing);
        slide.querySelectorAll('[data-hvs-play]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', playing ? 'true' : 'false');
        });
        var label = slide.querySelector('[data-hvs-label]');
        if (label) label.textContent = playing ? labels.pause : labels.play;
    }

    function paintMute(i) {
        var st = players[i];
        var btn = videoSlides[i].querySelector('[data-hvs-mute]');
        if (!btn) return;
        var show = !!(st && st.preview && !st.user);
        btn.hidden = !show;
        if (!show) return;
        btn.classList.toggle('is-unmuted', !st.muted);
        btn.setAttribute('aria-pressed', st.muted ? 'false' : 'true');
        var text = btn.querySelector('[data-hvs-mute-label]');
        if (text) text.textContent = st.muted ? labels.unmute : labels.mute;
    }

    /** Any video on the current slide playing (preview or real) blocks auto-advance. */
    function currentIsPlaying() {
        if (!isVideo(current)) return false;
        var st = players[current];
        return !!(st && st.playing);
    }

    // ------------------------------------------------------------ embeds (YouTube / Vimeo)
    function embedPost(st, msg) {
        if (!st.iframe || !st.iframe.contentWindow) return;
        try { st.iframe.contentWindow.postMessage(JSON.stringify(msg), '*'); } catch (e) {}
    }

    function embedCommand(st, cmd) {
        if (st.provider === 'youtube') {
            var map = { play: 'playVideo', pause: 'pauseVideo', mute: 'mute', unmute: 'unMute' };
            embedPost(st, { event: 'command', func: map[cmd], args: [] });
        } else if (st.provider === 'vimeo') {
            var vmap = { play: { method: 'play' }, pause: { method: 'pause' }, mute: { method: 'setVolume', value: 0 }, unmute: { method: 'setVolume', value: 1 } };
            embedPost(st, vmap[cmd]);
        }
    }

    function embedSrc(url, provider, muted, box) {
        var sep = url.indexOf('?') === -1 ? '?' : '&';
        if (provider === 'youtube') {
            return url + sep + 'autoplay=1&playsinline=1&modestbranding=1&enablejsapi=1&mute=' + (muted ? 1 : 0)
                + '&origin=' + encodeURIComponent(window.location.origin);
        }
        if (provider === 'vimeo') {
            return url + sep + 'autoplay=1&playsinline=1&muted=' + (muted ? 1 : 0) + '&dnt=1';
        }
        if (provider === 'facebook' && box) {
            // Facebook's player lays itself out for the size it is told
            return url + sep + 'width=' + box.w + '&height=' + box.h;
        }
        return url; // the platform URL already asks for autoplay where supported
    }

    /** YouTube / Vimeo answer postMessage commands; the other platforms cannot be driven. */
    function isControllable(src) {
        if (typeof src.controllable === 'boolean') return src.controllable;
        return src.provider === 'youtube' || src.provider === 'vimeo';
    }

    // player events posted by the embeds → same playing/ended handling as <video>
    window.addEventListener('message', function (e) {
        Object.keys(players).forEach(function (k) {
            var st = players[k];
            if (!st.iframe || e.source !== st.iframe.contentWindow) return;
            var data = e.data;
            if (typeof data === 'string') { try { data = JSON.parse(data); } catch (err) { return; } }
            if (!data) return;
            var state = null;
            if (st.provider === 'youtube') {
                if (data.event === 'onStateChange') state = data.info;
                else if (data.event === 'infoDelivery' && data.info && typeof data.info.playerState === 'number') state = data.info.playerState;
                state = state === 1 ? 'play' : state === 2 ? 'pause' : state === 0 ? 'ended' : null;
            } else if (st.provider === 'vimeo') {
                if (data.event === 'ready') {
                    ['play', 'pause', 'ended'].forEach(function (ev) { embedPost(st, { method: 'addEventListener', value: ev }); });
                }
                state = ['play', 'pause', 'ended'].indexOf(data.event) !== -1 ? data.event : null;
            }
            if (state) onMediaState(+k, state);
        });
    });

    // ------------------------------------------------------------ typewriter description
    var typing = null;
    var TYPE_START = 750; // after the title has risen

    function typeDelay(ch) {
        var d = 24 + Math.random() * 30;
        if (/[.،,!؟?:؛]/.test(ch)) d += 200;
        return d;
    }

    /** Stop typing; the description always ends up complete. */
    function stopTyping() {
        if (!typing) return;
        window.clearTimeout(typing.timer);
        typing.el.textContent = typing.full;
        typing.el.style.minHeight = '';
        typing = null;
    }

    /** Type the slide's description letter by letter; returns the expected duration (ms). */
    function startTyping(i) {
        stopTyping();
        var el = videoSlides[i].querySelector('[data-typewriter]');
        if (!el) return 0;
        var full = el.getAttribute('data-full');
        if (full === null) {
            full = el.textContent.replace(/\s+/g, ' ').trim();
            el.setAttribute('data-full', full);
        }
        if (reduceMotion || !full) { el.textContent = full; return 0; }

        el.textContent = full;
        el.style.minHeight = el.offsetHeight + 'px'; // reserve the final height: no layout jump
        el.textContent = '';
        var sr = document.createElement('span');      // screen readers get the whole text at once
        sr.className = 'hvs-sr';
        sr.textContent = full;
        var shown = document.createElement('span');
        shown.setAttribute('aria-hidden', 'true');
        var text = document.createTextNode('');
        var caret = document.createElement('span');
        caret.className = 'hvs-caret';
        shown.appendChild(text);
        shown.appendChild(caret);
        el.appendChild(sr);
        el.appendChild(shown);

        var chars = Array.from(full); // code points: keeps Arabic letters and emoji intact
        // a fixed schedule (ms from the start for each letter): the typing follows the clock, so a
        // busy/slow device catches up instead of falling behind, and it always ends on time
        var schedule = [];
        var at = TYPE_START;
        chars.forEach(function (ch) { schedule.push(at); at += typeDelay(ch); });
        var eta = at;

        var k = 0;
        var t0 = Date.now();
        var job = { el: el, full: full, timer: null };
        function step() {
            if (typing !== job) return;
            var elapsed = Date.now() - t0;
            var before = k;
            while (k < chars.length && schedule[k] <= elapsed) k++;
            if (k > before) {
                text.nodeValue = chars.slice(0, k).join('');
            }
            if (k >= chars.length) {
                caret.classList.add('is-done');
                el.style.minHeight = '';
                typing = null;
                return;
            }
            job.timer = window.setTimeout(step, Math.max(12, schedule[k] - (Date.now() - t0)));
        }
        typing = job;
        job.timer = window.setTimeout(step, TYPE_START);

        return eta;
    }

    var typingEta = 0;

    // ------------------------------------------------------------ player lifecycle
    function mount(i, opts) {
        if (players[i]) return Promise.resolve(players[i]);
        setLoading(i, true);

        return fetchSource(i, opts.user).then(function (src) {
            if (i !== current) throw new Error('stale');
            var slide = videoSlides[i];
            var stage = slide.querySelector('[data-hvs-stage]');
            var st = { kind: src.kind, provider: src.provider, muted: !!opts.muted, user: !!opts.user, preview: !!opts.preview, preload: !!opts.preload, playing: false, retried: !!opts.retried };
            if (src.kind === 'embed') {
                st.controllable = isControllable(src);
                // an embed we cannot mute / pause would play aloud on its own: wait for the visitor's click
                if (!st.controllable && !st.user) throw new Error('nopreview');
            }

            if (src.kind === 'hls' || src.kind === 'file') {
                var v = document.createElement('video');
                v.setAttribute('playsinline', '');
                v.setAttribute('controlslist', 'nodownload noplaybackrate');
                v.setAttribute('disablepictureinpicture', '');
                // an intent preload only fetches the start; real playback loads normally
                v.preload = opts.preload ? 'metadata' : 'auto';
                v.muted = st.muted;
                v.controls = st.user;
                v.addEventListener('contextmenu', function (e) { e.preventDefault(); });
                v.addEventListener('playing', function () { if (!st.dead) onMediaState(i, 'play'); });
                v.addEventListener('waiting', function () { if (!st.dead) setLoading(i, true); });
                v.addEventListener('pause', function () { if (!st.dead && !v.ended) onMediaState(i, 'pause'); });
                v.addEventListener('ended', function () { if (!st.dead) onMediaState(i, 'ended'); });
                v.addEventListener('volumechange', function () {
                    if (st.dead) return;
                    st.muted = v.muted;
                    paintMute(i);
                });
                v.addEventListener('error', function () { if (!st.dead) onMediaError(i); });
                stage.appendChild(v);
                st.el = v;

                if (src.kind === 'hls') {
                    if (window.Hls && window.Hls.isSupported()) {
                        var cfg = window.dmFastStartHlsConfig ? window.dmFastStartHlsConfig() : { enableWorker: true, startFragPrefetch: true, capLevelToPlayerSize: true, abrEwmaDefaultEstimate: 1000000 };
                        // an intent preload fetches exactly one chunk, in the light quality, then stops
                        if (opts.preload) { cfg.startLevel = 0; cfg.capLevelToPlayerSize = false; }
                        st.hls = new window.Hls(cfg);
                        if (opts.preload) {
                            var firstChunk = function () {
                                st.hls.off(window.Hls.Events.FRAG_BUFFERED, firstChunk);
                                if (st.preload && !st.dead) { st.hls.stopLoad(); st.loadStopped = true; }
                            };
                            st.hls.on(window.Hls.Events.FRAG_BUFFERED, firstChunk);
                        }
                        var giveUp = function () { if (!st.dead) onMediaError(i); };
                        if (window.dmHlsRecovery) {
                            window.dmHlsRecovery(st.hls, giveUp); // retries + in-place recovery first
                        } else {
                            st.hls.on(window.Hls.Events.ERROR, function (evt, data) { if (data && data.fatal) giveUp(); });
                        }
                        st.hls.loadSource(src.url);
                        st.hls.attachMedia(v);
                    } else if (v.canPlayType('application/vnd.apple.mpegurl')) {
                        v.src = src.url;
                    } else {
                        throw new Error('hls');
                    }
                } else {
                    v.src = src.url;
                }
            } else if (src.kind === 'embed' && src.url) {
                var portrait = src.orientation === 'portrait';
                stage.classList.toggle('is-portrait', portrait);
                stage.classList.add('is-embed');
                var r = stage.getBoundingClientRect();
                var bh = Math.round(r.height) || 360;
                var box = portrait
                    ? { w: Math.round(bh * 9 / 16), h: bh }
                    : { w: Math.round(r.width) || 640, h: bh };
                var f = document.createElement('iframe');
                f.src = embedSrc(src.url, src.provider, st.muted, box);
                f.className = 'hvs__embed hvs__embed--' + (src.provider || 'web');
                f.title = slide.querySelector('.hvs__title') ? slide.querySelector('.hvs__title').textContent : '';
                f.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
                f.setAttribute('allowfullscreen', '');
                f.referrerPolicy = 'strict-origin-when-cross-origin';
                f.addEventListener('load', function () {
                    setLoading(i, false);
                    f.classList.add('is-loaded');
                    // ask the embed to report play / pause / ended
                    if (st.provider === 'youtube') embedPost(st, { event: 'listening', id: 'hero' + i, channel: 'widget' });
                    if (st.provider === 'vimeo') ['play', 'pause', 'ended'].forEach(function (ev) { embedPost(st, { method: 'addEventListener', value: ev }); });
                });
                stage.appendChild(f);
                st.iframe = f;
                slide.classList.add('is-started');
                st.playing = true; // autoplay=1; corrected by the embed's own events
                // a preview embed that never reports its state must not hold the slider forever
                if (st.preview) {
                    st.watchdog = window.setTimeout(function () {
                        if (!st.dead && !st.heard && !st.user) { st.playing = false; restartTimer(); }
                    }, 10000);
                }
            } else {
                throw new Error('none');
            }

            players[i] = st;
            paintPlaying(i);
            paintMute(i);
            restartTimer();
            return st;
        }).catch(function (err) {
            setLoading(i, false);
            if (err && err.message === 'stale') throw err;
            if (opts.user) openModal(i);
            throw err;
        });
    }

    /** Single place where play / pause / ended from <video> or an embed are handled. */
    function onMediaState(i, state) {
        var st = players[i];
        if (!st) return;
        if (st.iframe) st.heard = true;
        var slide = videoSlides[i];

        if (state === 'play') {
            setLoading(i, false);
            slide.classList.add('is-started');
            st.playing = true;
        } else if (state === 'pause') {
            st.playing = false;
            if (st.leaving) {
                // paused because the visitor moved to another slide: nothing else to do
                st.leaving = false;
            } else if (st.autoPaused) {
                // paused by us (slider scrolled away / tab hidden)
                st.autoPaused = false;
                setLoading(i, false);
            }
        } else if (state === 'ended') {
            st.playing = false;
            paintPlaying(i);
            if (i === current) {
                // the video finished: continue the cycle with the next slide
                window.setTimeout(function () { if (i === current) goTo(current + 1); }, 500);
            }
            return;
        }
        paintPlaying(i);
        if (i === current) restartTimer();
    }

    function onMediaError(i) {
        var st = players[i];
        var wasUser = st && st.user;
        var retried = st && st.retried;
        teardown(i);
        if (!wasUser) { restartTimer(); return; }
        if (!retried && i === current) {
            // e.g. a signed link expired while paused for a long time: get a fresh one once
            delete sourceCache[mediaId(i)];
            mount(i, { user: true, muted: false, retried: true }).then(function () { play(i); }).catch(function () {});
        } else {
            openModal(i);
        }
    }

    function play(i) {
        var st = players[i];
        if (!st) return;
        if (st.el) {
            st.el.muted = st.muted;
            var p = st.el.play();
            if (p && p.catch) {
                p.catch(function () {
                    setLoading(i, false);
                    // autoplay refused by the browser: fall back to the poster + play button
                    if (st.preview && !st.user) { teardown(i); restartTimer(); }
                });
            }
        } else if (st.iframe) {
            embedCommand(st, 'play');
            st.playing = true;
            paintPlaying(i);
        }
    }

    function pause(i, reason) {
        var st = players[i];
        if (!st) return;
        if (st.el) {
            if (st.el.paused) return;
            if (reason === 'leaving') st.leaving = true;
            if (reason === 'auto') st.autoPaused = true;
            st.el.pause();
        } else if (st.iframe && !st.controllable) {
            // no remote pause: remove the player when the visitor pauses or moves on (otherwise it
            // keeps talking off-screen); scrolling away / hiding the tab leaves it alone
            if (reason !== 'auto') teardown(i);
        } else if (st.iframe && st.playing) {
            embedCommand(st, 'pause');
            st.playing = false;
            paintPlaying(i);
        }
    }

    function teardown(i) {
        var st = players[i];
        var slide = videoSlides[i];
        if (st) {
            st.dead = true;
            if (st.watchdog) window.clearTimeout(st.watchdog);
            if (st.hls) { try { st.hls.destroy(); } catch (e) {} }
            if (st.el) {
                try { st.el.pause(); st.el.removeAttribute('src'); st.el.load(); } catch (e) {}
            }
            delete players[i];
        }
        var stage = slide.querySelector('[data-hvs-stage]');
        if (stage) {
            stage.innerHTML = '';
            stage.classList.remove('is-portrait', 'is-embed');
        }
        slide.classList.remove('is-started', 'is-loading');
        paintPlaying(i);
        paintMute(i);
    }

    // ------------------------------------------------------------ visitor actions on a video slide
    function togglePlay(i) {
        var st = players[i];
        if (!st) {
            mount(i, { user: true, muted: false }).then(function () { play(i); }).catch(function () {});
            return;
        }
        if (!st.user) {
            // the muted preview becomes a real viewing: sound on, controls on, count the view
            st.user = true;
            st.preview = false;
            st.preload = false;
            st.muted = false;
            countView(mediaId(i));
            if (st.hls && st.loadStopped) {
                st.loadStopped = false;
                st.hls.startLoad(-1); // continue from the preloaded chunk, qualities free to move up
            }
            if (st.el) st.el.preload = 'auto';
            if (st.el) {
                st.el.controls = true;
                st.el.muted = false;
                if (st.el.paused) play(i);
            } else if (st.iframe) {
                embedCommand(st, 'unmute');
                embedCommand(st, 'play');
                st.playing = true;
            }
            paintPlaying(i);
            paintMute(i);
            restartTimer();
            return;
        }
        var playing = st.el ? !st.el.paused : st.playing;
        if (playing) {
            pause(i);
            if (st.iframe) restartTimer();
        } else {
            if (st.el) st.el.controls = true;
            play(i);
        }
    }

    function toggleMute(i) {
        var st = players[i];
        if (!st) return;
        st.muted = !st.muted;
        if (st.el) {
            st.el.muted = st.muted;
            if (!st.muted) {
                var p = st.el.play();
                if (p && p.catch) {
                    p.catch(function () {
                        // the browser refused sound without a fresh user gesture: keep the preview going muted
                        st.muted = true;
                        st.el.muted = true;
                        st.el.play().catch(function () {});
                        paintMute(i);
                    });
                }
            }
        } else {
            embedCommand(st, st.muted ? 'mute' : 'unmute');
        }
        if (!st.muted) countView(mediaId(i));
        paintMute(i);
    }

    function startPreview() {
        if (!autoplay || !inView || document.hidden || !isVideo(current)) return;
        var i = current;
        var st = players[i];
        if (st) {
            if (st.preview && !st.user && ((st.el && st.el.paused) || (st.iframe && !st.playing))) play(i);
            return;
        }
        mount(i, { preview: true, muted: true }).then(function () { play(i); }).catch(function () {});
    }

    // ------------------------------------------------------------ slides (videos + originals)
    function loadPoster(n) {
        if (n < 0 || !isVideo(n)) return;
        var slide = videoSlides[n];
        var img = slide.querySelector('.hvs__poster[data-src]');
        if (img) {
            if (img.getAttribute('data-srcset')) { img.srcset = img.getAttribute('data-srcset'); img.removeAttribute('data-srcset'); }
            img.src = img.getAttribute('data-src');
            img.removeAttribute('data-src');
        }
        var amb = slide.querySelector('.hvs__ambient[data-bg]');
        if (amb) {
            amb.style.backgroundImage = 'url("' + amb.getAttribute('data-bg').replace(/"/g, '%22') + '")';
            amb.removeAttribute('data-bg');
        }
    }

    function setOld(k, on) {
        if (oldImgs[k]) oldImgs[k].classList.toggle('is-active', on);
        if (oldTexts[k]) oldTexts[k].classList.toggle('is-active', on);
    }

    function setVideoLayer(i, on) {
        var slide = videoSlides[i];
        slide.classList.toggle('is-active', on);
        if (on) {
            slide.removeAttribute('aria-hidden');
            slide.removeAttribute('inert');
        } else {
            slide.setAttribute('aria-hidden', 'true');
            slide.setAttribute('inert', '');
        }
    }

    function goTo(n) {
        n = (n + TOTAL) % TOTAL;
        if (n === current) return;
        var prev = current;

        if (isVideo(prev)) {
            pause(prev, 'leaving');
            setVideoLayer(prev, false);
            if (isVideo(n)) {
                // keep the outgoing layer opaque underneath until the next video slide has faded in
                var leaving = videoSlides[prev];
                leaving.classList.add('is-leaving');
                window.setTimeout(function () { leaving.classList.remove('is-leaving'); }, 850);
            }
        } else {
            setOld(prev - V, false);
        }

        current = n;
        stopTyping();
        typingEta = 0;
        if (isVideo(n)) {
            loadPoster(n);
            setVideoLayer(n, true);
            typingEta = startTyping(n);
        } else {
            setOld(n - V, true);
        }
        loadPoster((n + 1) % TOTAL);

        dots.forEach(function (d, k) {
            d.classList.toggle('is-active', k === n);
            if (k === n) d.setAttribute('aria-current', 'true');
            else d.removeAttribute('aria-current');
        });

        restartTimer();
        startPreview();
    }

    function stopTimer() {
        if (timer) { window.clearTimeout(timer); timer = null; }
    }

    function restartTimer() {
        stopTimer();
        var playing = currentIsPlaying();
        var interval = isVideo(current) ? Math.max(VIDEO_INTERVAL, typingEta + 3000) : OLD_INTERVAL;
        root.style.setProperty('--hero-interval', interval + 'ms');
        root.classList.toggle('is-engaged', playing);

        // restart the active dot's progress animation in step with the timer
        var fill = dots[current] && dots[current].querySelector('.hero-nav__fill');
        if (fill) { fill.style.animation = 'none'; void fill.offsetWidth; fill.style.animation = ''; }

        if (playing || hold || !inView || document.hidden) {
            root.classList.toggle('is-paused', !playing);
            return;
        }
        root.classList.remove('is-paused');
        timer = window.setTimeout(function () { goTo(current + 1); }, interval);
    }

    // ------------------------------------------------------------ events
    root.addEventListener('click', function (e) {
        var t = e.target;
        if (t.closest('[data-hvs-play]')) { e.preventDefault(); togglePlay(current); return; }
        if (t.closest('[data-hvs-mute]')) { e.preventDefault(); toggleMute(current); return; }
        if (t.closest('[data-hero-prev]')) { goTo(current - 1); return; }
        if (t.closest('[data-hero-next]')) { goTo(current + 1); return; }
        var dot = t.closest('[data-hero-go]');
        if (dot) { goTo(parseInt(dot.getAttribute('data-hero-go'), 10)); return; }
        // tapping a muted preview (no controls yet) turns it into a real viewing
        var pst = isVideo(current) ? players[current] : null;
        if (pst && pst.el && !pst.user && t === pst.el) { e.preventDefault(); togglePlay(current); }
    });

    root.addEventListener('keydown', function (e) {
        if (!e.target.closest('.hero-nav')) return;
        if (e.key === 'ArrowLeft') { e.preventDefault(); goTo(current + (rtl ? 1 : -1)); }
        if (e.key === 'ArrowRight') { e.preventDefault(); goTo(current + (rtl ? -1 : 1)); }
    });

    // swipe between slides (the video screen keeps its own gestures)
    var touchX = null;
    root.addEventListener('touchstart', function (e) {
        touchX = e.target.closest('.hvs__screen') ? null : e.touches[0].clientX;
    }, { passive: true });
    root.addEventListener('touchend', function (e) {
        if (touchX === null) return;
        var dx = e.changedTouches[0].clientX - touchX;
        touchX = null;
        if (Math.abs(dx) < 50) return;
        // RTL: the next slide sits on the left, so a swipe to the right brings it in
        goTo(current + ((dx > 0) === rtl ? 1 : -1));
    }, { passive: true });

    // intent preload: when the pointer rests on (or keyboard focus reaches) the play controls,
    // fetch the source and the first chunk so the click plays instantly
    function preloadCurrent() {
        if (!isVideo(current) || players[current] || saveData) return;
        // (for an embed that cannot be paused this only warms the source: it waits for the click)

        mount(current, { preload: true, muted: false }).catch(function () {});
    }
    root.addEventListener('pointerover', function (e) {
        if (e.pointerType === 'mouse' && e.target.closest('[data-hvs-play], .hvs__screen')) preloadCurrent();
    });
    root.addEventListener('focusin', function (e) {
        if (e.target.closest('[data-hvs-play]')) preloadCurrent();
    });

    // keyboard users get time to read: hold the rotation while a control has visible focus
    root.addEventListener('focusin', function (e) {
        var on = !!(e.target.matches && e.target.matches(':focus-visible'));
        if (on !== hold) { hold = on; restartTimer(); }
    });
    root.addEventListener('focusout', function (e) {
        if (hold && !root.contains(e.relatedTarget)) { hold = false; restartTimer(); }
    });

    function pauseAll() {
        Object.keys(players).forEach(function (k) { pause(+k, 'auto'); });
    }

    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            var visible = entries[0].intersectionRatio >= 0.35;
            if (visible === inView) return;
            inView = visible;
            if (!inView) { pauseAll(); stopTyping(); }
            else startPreview();
            restartTimer();
        }, { threshold: [0, 0.35, 0.6] }).observe(root);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { pauseAll(); stopTyping(); }
        else startPreview();
        restartTimer();
    });

    // ------------------------------------------------------------ start (video 1 is active from the markup)
    loadPoster(0);
    loadPoster(1 % TOTAL);
    typingEta = startTyping(0);
    restartTimer();
    startPreview();
})(window, document);
