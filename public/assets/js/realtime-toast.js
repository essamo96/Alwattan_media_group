/**
 * Shared live-notification toasts (admin panel, member portal, public site).
 * Self-contained: injects its own CSS, escapes every string, RTL/LTR aware.
 *
 *   RealtimeToast.show({ title, message, tone, icon, url, time })
 *   tone: primary | danger | warning | success | info
 *   icon: comment | reply | heart | bookmark | like | bell | cart | user | check
 */
(function (window, document) {
    'use strict';

    if (window.RealtimeToast) return;

    var MAX = 4;
    var DURATION = 7000;

    var ICONS = {
        comment: '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        reply: '<path d="M9 17 4 12l5-5"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/>',
        heart: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/>',
        bookmark: '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
        like: '<path d="M7 10v11"/><path d="M15 5.9 14 10h5.8a2 2 0 0 1 2 2.3l-1.4 7A2 2 0 0 1 18.4 21H7V10l4.3-7.3A1.9 1.9 0 0 1 15 5.9z"/>',
        bell: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
        cart: '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-3.9 3.6-7 8-7s8 3.1 8 7"/>',
        check: '<circle cx="12" cy="12" r="9"/><path d="m8 12.2 2.8 2.8L16 9.5"/>'
    };

    var TONES = {
        primary: '#0077ff',
        danger: '#e5484d',
        warning: '#f59e0b',
        success: '#16a34a',
        info: '#7c3aed'
    };

    var CSS =
        '.rt-toasts{position:fixed;bottom:20px;inset-inline-end:20px;z-index:100000;display:flex;flex-direction:column-reverse;gap:10px;width:min(360px,calc(100vw - 32px));pointer-events:none}' +
        '.rt-toast{--rt-tone:#0077ff;position:relative;display:flex;gap:12px;align-items:flex-start;padding:14px 14px 16px;border-radius:14px;background:#fff;color:#1a2340;' +
            'box-shadow:0 18px 40px -12px rgba(15,27,61,.35),0 2px 6px rgba(15,27,61,.08);border:1px solid rgba(15,27,61,.08);overflow:hidden;pointer-events:auto;cursor:default;' +
            'font-family:inherit;font-size:14px;line-height:1.55;text-align:start;opacity:0;transform:translateY(12px) scale(.98);transition:opacity .28s ease,transform .28s cubic-bezier(.2,.7,.2,1)}' +
        '.rt-toast.is-in{opacity:1;transform:none}' +
        '.rt-toast.is-out{opacity:0;transform:translateY(8px) scale(.98)}' +
        '.rt-toast[data-url]{cursor:pointer}' +
        '.rt-toast[data-url]:hover{box-shadow:0 22px 46px -12px rgba(15,27,61,.42),0 2px 6px rgba(15,27,61,.1)}' +
        '.rt-toast__icon{flex:0 0 auto;display:grid;place-items:center;width:38px;height:38px;border-radius:11px;color:var(--rt-tone);background:var(--rt-soft)}' +
        '.rt-toast__icon svg{width:19px;height:19px;display:block}' +
        '.rt-toast__body{flex:1;min-width:0}' +
        '.rt-toast__title{display:flex;align-items:center;gap:8px;font-weight:700;font-size:14px;color:#0f1b3d;margin:0 0 2px}' +
        '.rt-toast__time{font-weight:600;font-size:11px;color:#8792ad;white-space:nowrap}' +
        '.rt-toast__msg{margin:0;color:#4b5675;font-size:13px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;word-break:break-word}' +
        '.rt-toast__close{flex:0 0 auto;display:grid;place-items:center;width:26px;height:26px;margin:-4px;border:0;border-radius:8px;background:transparent;color:#8792ad;cursor:pointer;padding:0}' +
        '.rt-toast__close:hover{background:rgba(15,27,61,.06);color:#0f1b3d}' +
        '.rt-toast__close svg{width:14px;height:14px}' +
        '.rt-toast__bar{position:absolute;inset-inline:0;bottom:0;height:3px;background:var(--rt-tone);transform-origin:var(--rt-origin,right);animation:rtBar linear forwards}' +
        '.rt-toast:hover .rt-toast__bar{animation-play-state:paused}' +
        '[dir="ltr"] .rt-toast__bar{--rt-origin:left}' +
        '@keyframes rtBar{from{transform:scaleX(1)}to{transform:scaleX(0)}}' +
        '[data-bs-theme="dark"] .rt-toast{background:#1e2235;color:#e7eaf3;border-color:rgba(255,255,255,.08)}' +
        '[data-bs-theme="dark"] .rt-toast__title{color:#fff}' +
        '[data-bs-theme="dark"] .rt-toast__msg{color:#b5bdd3}' +
        '@media (prefers-reduced-motion:reduce){.rt-toast{transition:none}.rt-toast__bar{animation:none}}';

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function svg(name) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            (ICONS[name] || ICONS.bell) + '</svg>';
    }

    function soften(hex) {
        var n = parseInt(hex.slice(1), 16);
        return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',.13)';
    }

    var container = null;

    function ensureContainer() {
        if (container && document.body.contains(container)) return container;
        if (!document.getElementById('rt-toast-css')) {
            var style = document.createElement('style');
            style.id = 'rt-toast-css';
            style.textContent = CSS;
            document.head.appendChild(style);
        }
        container = document.createElement('div');
        container.className = 'rt-toasts';
        container.setAttribute('role', 'region');
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Notifications' : 'الإشعارات');
        document.body.appendChild(container);
        return container;
    }

    function dismiss(el) {
        if (!el || el.classList.contains('is-out')) return;
        el.classList.add('is-out');
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 300);
    }

    function show(opts) {
        opts = opts || {};
        var box = ensureContainer();
        var tone = TONES[opts.tone] || TONES.primary;
        var isEn = (document.documentElement.lang || '').indexOf('en') === 0;

        var el = document.createElement('div');
        el.className = 'rt-toast';
        el.style.setProperty('--rt-tone', tone);
        el.style.setProperty('--rt-soft', soften(tone));
        if (opts.url) el.setAttribute('data-url', opts.url);
        el.innerHTML =
            '<span class="rt-toast__icon">' + svg(opts.icon) + '</span>' +
            '<div class="rt-toast__body">' +
                '<p class="rt-toast__title"><span>' + escapeHtml(opts.title) + '</span>' +
                '<span class="rt-toast__time">' + escapeHtml(opts.time || (isEn ? 'now' : 'الآن')) + '</span></p>' +
                (opts.message ? '<p class="rt-toast__msg">' + escapeHtml(opts.message) + '</p>' : '') +
            '</div>' +
            '<button type="button" class="rt-toast__close" aria-label="' + (isEn ? 'Dismiss' : 'إغلاق') + '">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>' +
            '</button>' +
            '<span class="rt-toast__bar" style="animation-duration:' + DURATION + 'ms"></span>';

        box.appendChild(el);
        while (box.children.length > MAX) dismiss(box.firstElementChild);
        requestAnimationFrame(function () { el.classList.add('is-in'); });

        var bar = el.querySelector('.rt-toast__bar');
        bar.addEventListener('animationend', function () { dismiss(el); });

        el.addEventListener('click', function (e) {
            if (e.target.closest('.rt-toast__close')) { dismiss(el); return; }
            if (opts.url) window.location.href = opts.url;
        });

        return el;
    }

    window.RealtimeToast = { show: show, escape: escapeHtml, icon: svg };
})(window, document);
