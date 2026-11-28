/*
 * Member portal auth screens: password visibility, Caps Lock hint,
 * submit loading state, inline-error clearing and the notes counter.
 * Pure progressive enhancement — every form works without it.
 */
(function () {
    'use strict';

    // ---- show / hide password ----
    document.querySelectorAll('[data-pa-toggle-password]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('data-pa-toggle-password'));
        if (!input) return;
        btn.addEventListener('click', function () {
            var reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            btn.classList.toggle('is-visible', reveal);
            btn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            btn.setAttribute('aria-label', btn.getAttribute(reveal ? 'data-label-hide' : 'data-label-show'));
            var end = input.value.length;
            input.focus();
            try { input.setSelectionRange(end, end); } catch (e) { /* type=password in some engines */ }
        });
    });

    // ---- Caps Lock hint ----
    document.querySelectorAll('[data-pa-caps-watch]').forEach(function (input) {
        var hint = document.getElementById(input.getAttribute('data-pa-caps-watch'));
        if (!hint) return;
        function check(e) {
            if (typeof e.getModifierState === 'function') {
                hint.hidden = !e.getModifierState('CapsLock');
            }
        }
        input.addEventListener('keydown', check);
        input.addEventListener('keyup', check);
        input.addEventListener('blur', function () { hint.hidden = true; });
    });

    // ---- submit loading state (runs only after native validation passes) ----
    function setLoading(btn, on) {
        var label = btn.querySelector('.pa-btn__label');
        if (label) {
            if (!btn.hasAttribute('data-idle-text')) btn.setAttribute('data-idle-text', label.textContent);
            label.textContent = on
                ? (btn.getAttribute('data-loading-text') || label.textContent)
                : btn.getAttribute('data-idle-text');
        }
        btn.classList.toggle('is-loading', on);
        btn.disabled = on;
        btn.setAttribute('aria-busy', on ? 'true' : 'false');
    }

    document.querySelectorAll('form[data-pa-form]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var btn = form.querySelector('button[type="submit"]');
            if (!btn) return;
            if (btn.classList.contains('is-loading')) {
                e.preventDefault();
                return;
            }
            setLoading(btn, true);
        });
    });

    // returning via the back button restores the page from bfcache with the spinner still on
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('.pa-btn.is-loading').forEach(function (btn) { setLoading(btn, false); });
    });

    // ---- clear a field's server error as soon as the user edits it ----
    document.querySelectorAll('.pa-control.is-invalid .pa-input').forEach(function (input) {
        input.addEventListener('input', function onEdit() {
            var control = input.closest('.pa-control');
            if (control) control.classList.remove('is-invalid');
            input.removeAttribute('aria-invalid');
            var field = input.closest('.pa-field');
            var err = field && field.querySelector('.pa-error');
            if (err) err.hidden = true;
            input.removeEventListener('input', onEdit);
        });
    });

    // ---- character counter ----
    document.querySelectorAll('[data-pa-count]').forEach(function (field) {
        var counter = document.getElementById(field.getAttribute('data-pa-count'));
        var max = parseInt(field.getAttribute('maxlength'), 10) || 0;
        if (!counter || !max) return;
        var out = counter.querySelector('bdi') || counter;
        function update() {
            var len = field.value.length;
            out.textContent = len + ' / ' + max;
            counter.classList.toggle('is-near', len >= max * 0.9);
        }
        field.addEventListener('input', update);
        update();
    });
})();
