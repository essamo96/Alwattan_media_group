(function () {
    var cfg = window.MediaUploadConfig || {};
    if (!cfg.uploadUrl || !cfg.workerUrl || !navigator.serviceWorker) return;

    var jobs = {};
    var box = null;
    var ready = navigator.serviceWorker.register(cfg.workerUrl, { scope: '/admin/', updateViaCache: 'none' }).catch(function () {
        return navigator.serviceWorker.register(cfg.workerUrl, { scope: '/admin/' });
    }).then(function (reg) {
        if (reg && reg.update) reg.update();
        return navigator.serviceWorker.ready;
    });

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function root() {
        if (box) return box;
        box = document.createElement('div');
        box.id = 'media-upload-tray';
        box.setAttribute('dir', 'rtl');
        box.style.cssText = 'position:fixed;left:16px;bottom:16px;z-index:1090;width:320px;max-width:calc(100vw - 32px);';
        document.body.appendChild(box);
        return box;
    }

    function statusText(job) {
        var pct = Math.round((job.progress || 0) * 100);
        if (job.status === 'done') return 'اكتمل الرفع';
        if (job.status === 'error') return job.error || 'تعذّر الرفع';
        if (job.status === 'waiting') return 'بانتظار حفظ الخصائص';
        if (job.status === 'attaching') return 'جاري ربط الملف بالمحتوى';
        return 'جاري الرفع ' + pct + '%';
    }

    function render() {
        var ids = Object.keys(jobs);
        var node = root();
        if (!ids.length) {
            node.style.display = 'none';
            node.innerHTML = '';
            return;
        }
        node.style.display = 'block';
        node.innerHTML = ids.map(function (id) {
            var job = jobs[id];
            var pct = Math.round((job.progress || 0) * 100);
            var cancel = job.status === 'done' ? '' : '<button type="button" class="btn btn-sm btn-light mt-2" data-cancel="' + escapeHtml(job.id) + '">إلغاء</button>';
            return '<div class="card shadow-sm mb-2"><div class="card-body p-3">'
                + '<div class="fw-bold text-truncate">' + escapeHtml(job.label || 'ملف وسائط') + '</div>'
                + '<div class="text-muted fs-7 mt-1">' + escapeHtml(statusText(job)) + '</div>'
                + '<div class="progress mt-2" style="height:6px"><div class="progress-bar" style="width:' + pct + '%"></div></div>'
                + cancel
                + '</div></div>';
        }).join('');
        if (!node.dataset.bound) {
            node.dataset.bound = '1';
            node.addEventListener('click', function (event) {
                var button = event.target.closest('[data-cancel]');
                if (!button || !window.MediaUploadTray) return;
                window.MediaUploadTray.cancel(button.getAttribute('data-cancel'));
            });
        }
    }

    function remember(msg) {
        if (!msg || !msg.id) return;
        jobs[msg.id] = {
            id: msg.id,
            label: msg.label || (jobs[msg.id] && jobs[msg.id].label) || 'ملف وسائط',
            progress: typeof msg.progress === 'number' ? msg.progress : ((jobs[msg.id] && jobs[msg.id].progress) || 0),
            status: msg.status || 'uploading',
            error: msg.error || ''
        };
        render();
    }

    navigator.serviceWorker.addEventListener('message', function (ev) {
        var msg = ev.data || {};
        if (msg.type === 'snapshot') {
            jobs = {};
            (msg.jobs || []).forEach(remember);
            render();
        } else if (msg.type === 'progress') {
            remember(msg);
        } else if (msg.type === 'removed') {
            delete jobs[msg.id];
            render();
        } else if (msg.type === 'need-token') {
            var meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) post({ type: 'token', token: meta.getAttribute('content') });
        }
    });

    function token() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function post(msg) {
        return ready.then(function (reg) {
            var target = (reg && reg.active) || navigator.serviceWorker.controller;
            if (target) target.postMessage(msg);
        }).catch(function () {});
    }

    ready.then(function () { return post({ type: 'hello' }); });

    window.MediaUploadTray = {
        enqueue: function (file, opts) {
            if (!file) return null;
            var id = 'u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
            var label = (opts && opts.label) || file.name || 'ملف وسائط';
            post({
                type: 'enqueue',
                id: id,
                file: file,
                label: label,
                token: token(),
                uploadUrl: cfg.uploadUrl,
                attachUrl: cfg.attachUrl,
                chunkSize: cfg.chunkSize,
                parallel: cfg.parallel
            });
            remember({ id: id, label: label, progress: 0, status: 'uploading' });
            return id;
        },
        bind: function (id, itemId, label) {
            if (!id || !itemId) return;
            post({ type: 'bind', id: id, itemId: itemId, label: label || '' });
            if (jobs[id] && label) jobs[id].label = label;
            render();
        },
        cancel: function (id) {
            if (!id) return;
            post({ type: 'cancel', id: id });
            delete jobs[id];
            render();
        }
    };
})();
