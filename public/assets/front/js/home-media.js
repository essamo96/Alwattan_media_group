/* ==========================================================================
   Homepage digital-media video slider (#section-hero-videos), shown before the
   existing hero slider. Behaviour:
   - Nothing is downloaded up front: the playable source (encrypted HLS, original
     file or YouTube/Vimeo embed — decided server-side by the encryption setting)
     is fetched from /digital-media/{id}/source only when a slide plays.
   - data-mode="click": video plays only from "تشغيل الفيديو" / the big play button.
     data-mode="autoplay_muted": the active slide previews muted with an unmute button
     (skipped for prefers-reduced-motion and Save-Data visitors).
   - Auto-rotation stops while the visitor plays a video, pauses on hover/focus,
     when the slider leaves the viewport and when the tab is hidden.
   ========================================================================== */
(function (window, document) {
    'use strict';

    var root = document.getElementById('section-hero-videos');
    if (!root) return;

    var slides = Array.prototype.slice.call(root.querySelectorAll('.hvs__slide'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-hvs-go]'));
    var ambient = Array.prototype.slice.call(root.querySelectorAll('.hvs__ambient-img'));
    if (!slides.length) return;

    var rtl = (document.documentElement.getAttribute('dir') || '').toLowerCase() === 'rtl';
    var base = root.getAttribute('data-source-base');
    var interval = parseInt(root.getAttribute('data-interval'), 10) || 8000;
    var labels = {
        play: root.getAttribute('data-label-play') || 'Play',
        pause: root.getAttribute('data-label-pause') || 'Pause',
        unmute: root.getAttribute('data-label-unmute') || 'Unmute',
        mute: root.getAttribute('data-label-mute') || 'Mute'
    };
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var saveData = !!(navigator.connection && navigator.connection.saveData);
    var autoplay = root.getAttribute('data-mode') === 'autoplay_muted' && !reduceMotion && !saveData;
    var multi = slides.length > 1;

    var current = 0;
    var timer = null;
    var engaged = false;     // the visitor is watching: no auto-rotation
    var hold = false;        // pointer/focus inside the slider
    var inView = true;
    var players = {};        // slide index -> player state
    var sourceCache = {};    // media id -> {data, at}
    var counted = {};        // media ids whose view was counted this page load
    var SOURCE_TTL = 4 * 60 * 1000; // signed HLS URLs live 5 minutes server-side

    root.style.setProperty('--hvs-interval', interval + 'ms');

    // ------------------------------------------------------------ helpers
    function mediaId(i) { return slides[i].getAttribute('data-media-id'); }

    function fetchSource(i, count) {
        var id = mediaId(i);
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
            var more = slides[i].querySelector('.hvs-btn--ghost');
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

    function setLoading(i, on) { slides[i].classList.toggle('is-loading', !!on); }

    // "is-playing" (pause icon / label) reflects the visitor's own viewing, not a muted preview
    function paintPlaying(i) {
        var slide = slides[i];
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
        var btn = slides[i].querySelector('[data-hvs-mute]');
        if (!btn) return;
        // the unmute pill is for the muted autoplay preview; once the visitor engages,
        // native controls (video) or the embed's own controls take over
        var show = !!(st && st.preview && !st.user);
        btn.hidden = !show;
        if (!show) return;
        btn.classList.toggle('is-unmuted', !st.muted);
        btn.setAttribute('aria-pressed', st.muted ? 'false' : 'true');
        var text = btn.querySelector('[data-hvs-mute-label]');
        if (text) text.textContent = st.muted ? labels.unmute : labels.mute;
    }

    // ------------------------------------------------------------ embeds (YouTube / Vimeo)
    function embedCommand(st, cmd) {
        if (!st.iframe || !st.iframe.contentWindow) return;
        var msg;
        if (st.provider === 'youtube') {
            var map = { play: 'playVideo', pause: 'pauseVideo', mute: 'mute', unmute: 'unMute' };
            msg = { event: 'command', func: map[cmd], args: [] };
        } else if (st.provider === 'vimeo') {
            var vmap = { play: { method: 'play' }, pause: { method: 'pause' }, mute: { method: 'setVolume', value: 0 }, unmute: { method: 'setVolume', value: 1 } };
            msg = vmap[cmd];
        }
        if (msg) {
            try { st.iframe.contentWindow.postMessage(JSON.stringify(msg), '*'); } catch (e) {}
        }
    }

    function embedSrc(url, provider, muted) {
        var sep = url.indexOf('?') === -1 ? '?' : '&';
        if (provider === 'youtube') {
            return url + sep + 'autoplay=1&playsinline=1&modestbranding=1&enablejsapi=1&mute=' + (muted ? 1 : 0)
                + '&origin=' + encodeURIComponent(window.location.origin);
        }
        return url + sep + 'autoplay=1&playsinline=1&muted=' + (muted ? 1 : 0) + '&dnt=1';
    }

    // ------------------------------------------------------------ player lifecycle
    function mount(i, opts) {
        if (players[i]) return Promise.resolve(players[i]);
        setLoading(i, true);

        return fetchSource(i, opts.user).then(function (src) {
            if (i !== current) throw new Error('stale');
            var slide = slides[i];
            var stage = slide.querySelector('[data-hvs-stage]');
            var st = { kind: src.kind, provider: src.provider, muted: !!opts.muted, user: !!opts.user, preview: !!opts.preview, playing: false };

            if (src.kind === 'hls' || src.kind === 'file') {
                var v = document.createElement('video');
                v.setAttribute('playsinline', '');
                v.setAttribute('controlslist', 'nodownload noplaybackrate');
                v.setAttribute('disablepictureinpicture', '');
                v.preload = 'auto';
                v.muted = st.muted;
                v.controls = st.user;
                v.addEventListener('contextmenu', function (e) { e.preventDefault(); });
                v.addEventListener('playing', function () {
                    if (st.dead) return;
                    setLoading(i, false);
                    slide.classList.add('is-started');
                    st.playing = true;
                    paintPlaying(i);
                });
                v.addEventListener('waiting', function () { if (!st.dead) setLoading(i, true); });
                v.addEventListener('pause', function () {
                    if (st.dead) return;
                    st.playing = false;
                    paintPlaying(i);
                    if (st.autoPaused) {
                        // paused by us (slider scrolled away / tab hidden): the visitor keeps their place
                        st.autoPaused = false;
                        setLoading(i, false);
                    } else if (st.user && !v.ended) {
                        onUserPaused();
                    }
                });
                v.addEventListener('ended', function () { if (!st.dead) onEnded(i); });
                v.addEventListener('volumechange', function () {
                    if (st.dead) return;
                    st.muted = v.muted;
                    paintMute(i);
                });
                v.addEventListener('error', function () {
                    if (st.dead) return;
                    teardown(i);
                    if (st.user) openModal(i);
                });
                stage.appendChild(v);
                st.el = v;

                if (src.kind === 'hls') {
                    if (window.Hls && window.Hls.isSupported()) {
                        st.hls = new window.Hls({ enableWorker: true, xhrSetup: function (xhr) { xhr.withCredentials = true; } });
                        st.hls.on(window.Hls.Events.ERROR, function (evt, data) {
                            if (!st.dead && data && data.fatal) { teardown(i); if (st.user) openModal(i); }
                        });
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
                var f = document.createElement('iframe');
                f.src = embedSrc(src.url, src.provider, st.muted);
                f.title = slide.querySelector('.hvs__title') ? slide.querySelector('.hvs__title').textContent : '';
                f.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
                f.setAttribute('allowfullscreen', '');
                f.referrerPolicy = 'strict-origin-when-cross-origin';
                f.addEventListener('load', function () { setLoading(i, false); });
                stage.appendChild(f);
                st.iframe = f;
                st.playing = true;
                slide.classList.add('is-started');
            } else {
                throw new Error('none');
            }

            players[i] = st;
            paintPlaying(i);
            paintMute(i);
            return st;
        }).catch(function (err) {
            setLoading(i, false);
            if (err && err.message === 'stale') throw err;
            if (opts.user) openModal(i);
            throw err;
        });
    }

    function play(i) {
        var st = players[i];
        if (!st) return;
        if (st.el) {
            st.el.muted = st.muted;
            var p = st.el.play();
            if (p && p.catch) {
                p.catch(function () {
                    // autoplay refused (browser policy): fall back to the poster + play button
                    setLoading(i, false);
                    if (st.preview && !st.user) teardown(i);
                });
            }
        } else if (st.iframe) {
            embedCommand(st, 'play');
            st.playing = true;
            paintPlaying(i);
        }
    }

    function pause(i) {
        var st = players[i];
        if (!st) return;
        if (st.el) {
            st.el.pause();
        } else if (st.iframe) {
            embedCommand(st, 'pause');
            st.playing = false;
            paintPlaying(i);
        }
    }

    function teardown(i) {
        var st = players[i];
        var slide = slides[i];
        if (st) {
            st.dead = true;
            if (st.hls) { try { st.hls.destroy(); } catch (e) {} }
            if (st.el) {
                try { st.el.pause(); st.el.removeAttribute('src'); st.el.load(); } catch (e) {}
            }
            delete players[i];
        }
        var stage = slide.querySelector('[data-hvs-stage]');
        if (stage) stage.innerHTML = '';
        slide.classList.remove('is-started', 'is-loading');
        paintPlaying(i);
        paintMute(i);
    }

    // ------------------------------------------------------------ visitor actions
    function engage() {
        engaged = true;
        root.classList.add('is-engaged');
        stopTimer();
    }

    function disengage() {
        engaged = false;
        root.classList.remove('is-engaged');
        restartTimer();
    }

    function onUserPaused() {
        // a paused video keeps its place; the slider may move on again after a full interval
        disengage();
    }

    function onEnded(i) {
        var st = players[i];
        if (st) st.playing = false;
        paintPlaying(i);
        if (st && st.user) {
            disengage();
        } else if (multi) {
            goTo(current + 1);
        } else {
            teardown(i);
        }
    }

    function togglePlay(i) {
        var st = players[i];
        if (!st) {
            engage();
            mount(i, { user: true, muted: false }).then(function () { play(i); }).catch(function () { disengage(); });
            return;
        }
        if (!st.user) {
            // the muted preview becomes a real viewing: sound on, controls on, count the view
            st.user = true;
            st.preview = false;
            st.muted = false;
            countView(mediaId(i));
            engage();
            if (st.el) {
                st.el.controls = true;
                st.el.muted = false;
                if (st.el.paused) play(i);
            } else if (st.iframe) {
                embedCommand(st, 'unmute');
                embedCommand(st, 'play');
            }
            paintPlaying(i);
            paintMute(i);
            return;
        }
        var playing = st.el ? !st.el.paused : st.playing;
        if (playing) {
            pause(i);
            if (st.iframe) disengage();
        } else {
            engage();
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
        if (!st.muted) {
            // listening with sound = watching: stop the rotation, count the view
            countView(mediaId(i));
            engage();
        }
        paintMute(i);
    }

    function startPreview() {
        if (!autoplay || !inView || document.hidden) return;
        var i = current;
        var st = players[i];
        if (st) {
            if (st.preview && !st.user && ((st.el && st.el.paused) || (st.iframe && !st.playing))) play(i);
            return;
        }
        mount(i, { preview: true, muted: true }).then(function () { play(i); }).catch(function () {});
    }

    // ------------------------------------------------------------ slides
    function loadPoster(i) {
        if (i < 0 || i >= slides.length) return;
        var img = slides[i].querySelector('.hvs__poster[data-src]');
        if (img) { img.src = img.getAttribute('data-src'); img.removeAttribute('data-src'); }
        var amb = ambient[i];
        if (amb && amb.getAttribute('data-bg')) {
            amb.style.backgroundImage = 'url("' + amb.getAttribute('data-bg').replace(/"/g, '%22') + '")';
            amb.removeAttribute('data-bg');
        }
    }

    function goTo(n) {
        if (!multi) return;
        n = (n + slides.length) % slides.length;
        if (n === current) return;

        teardown(current);
        slides[current].classList.remove('is-active');
        slides[current].setAttribute('aria-hidden', 'true');
        slides[current].setAttribute('inert', '');
        if (ambient[current]) ambient[current].classList.remove('is-active');

        current = n;
        loadPoster(n);
        loadPoster((n + 1) % slides.length);
        slides[n].classList.add('is-active');
        slides[n].removeAttribute('aria-hidden');
        slides[n].removeAttribute('inert');
        if (ambient[n]) ambient[n].classList.add('is-active');

        dots.forEach(function (d, k) {
            d.classList.toggle('is-active', k === n);
            if (k === n) d.setAttribute('aria-current', 'true');
            else d.removeAttribute('aria-current');
        });

        engaged = false;
        root.classList.remove('is-engaged');
        restartTimer();
        startPreview();
    }

    function stopTimer() {
        if (timer) { window.clearTimeout(timer); timer = null; }
    }

    function restartTimer() {
        stopTimer();
        if (!multi) return;
        // restart the active dot's progress animation in step with the timer
        var fill = dots[current] && dots[current].querySelector('.hvs__dot-fill');
        if (fill) { fill.style.animation = 'none'; void fill.offsetWidth; fill.style.animation = ''; }
        if (engaged || hold || !inView || document.hidden) {
            root.classList.add('is-paused');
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
        // tapping a muted preview (no controls yet) turns it into a real viewing
        var pst = players[current];
        if (pst && pst.el && !pst.user && t === pst.el) { e.preventDefault(); togglePlay(current); return; }
        if (t.closest('[data-hvs-prev]')) { goTo(current - 1); return; }
        if (t.closest('[data-hvs-next]')) { goTo(current + 1); return; }
        var dot = t.closest('[data-hvs-go]');
        if (dot) goTo(parseInt(dot.getAttribute('data-hvs-go'), 10));
    });

    root.addEventListener('keydown', function (e) {
        if (!multi || !e.target.closest('.hvs__nav')) return;
        if (e.key === 'ArrowLeft') { e.preventDefault(); goTo(current + (rtl ? 1 : -1)); }
        if (e.key === 'ArrowRight') { e.preventDefault(); goTo(current + (rtl ? -1 : 1)); }
    });

    // swipe between slides on the text area (the video keeps its own gestures)
    var touchX = null;
    root.addEventListener('touchstart', function (e) {
        touchX = e.target.closest('.hvs__screen') ? null : e.touches[0].clientX;
    }, { passive: true });
    root.addEventListener('touchend', function (e) {
        if (touchX === null || !multi) return;
        var dx = e.changedTouches[0].clientX - touchX;
        touchX = null;
        if (Math.abs(dx) < 50) return;
        // RTL: the next slide sits on the left, so a swipe to the right brings it in
        goTo(current + ((dx > 0) === rtl ? 1 : -1));
    }, { passive: true });

    function setHold(on) {
        if (hold === on) return;
        hold = on;
        restartTimer();
    }
    root.addEventListener('mouseenter', function () { setHold(true); });
    root.addEventListener('mouseleave', function () { setHold(false); });
    root.addEventListener('focusin', function () { setHold(true); });
    root.addEventListener('focusout', function (e) {
        if (!root.contains(e.relatedTarget)) setHold(false);
    });

    function pauseAll() {
        Object.keys(players).forEach(function (k) {
            var st = players[k];
            if (st.el && !st.el.paused) {
                st.autoPaused = true;
                st.el.pause();
            } else if (st.iframe && st.playing) {
                pause(+k);
            }
        });
    }

    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            var visible = entries[0].intersectionRatio >= 0.35;
            if (visible === inView) return;
            inView = visible;
            if (!inView) {
                pauseAll();
            } else {
                startPreview();
            }
            restartTimer();
        }, { threshold: [0, 0.35, 0.6] }).observe(root);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            pauseAll();
        } else {
            startPreview();
        }
        restartTimer();
    });

    // ------------------------------------------------------------ start
    loadPoster(0);
    if (multi) loadPoster(1);
    restartTimer();
    startPreview();
})(window, document);
