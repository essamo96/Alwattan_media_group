<script src="https://cdn.jsdelivr.net/npm/resumablejs@1.1.0/resumable.min.js"></script>
<script>
(function () {
    function toggleSource() {
        var source = $('input[name="source_type"]:checked').val();
        if (source === 'external') {
            $('#source_external').removeClass('d-none');
            $('#source_upload').addClass('d-none');
            if (typeof hideFrameSource === 'function') hideFrameSource();
        } else {
            $('#source_external').addClass('d-none');
            $('#source_upload').removeClass('d-none');
        }
    }
    $('input[name="source_type"]').on('change', toggleSource);
    toggleSource();

    // ---- pick a poster frame from the selected video when no cover image exists ----
    var frameVideo = document.getElementById('video-frame-source');
    var frameSeek = document.getElementById('video-frame-seek');
    var frameUse = document.getElementById('video-frame-use');
    var frameBox = document.getElementById('video-frame-picker');
    var frameTime = document.getElementById('video-frame-time');
    var frameObjectUrl = null;
    var frameAutoOnce = false;
    var framePendingAuto = false;

    function formatFrameTime(seconds) {
        seconds = Math.max(0, Math.floor(seconds || 0));
        var m = Math.floor(seconds / 60);
        var s = seconds % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    function thumbnailIsEmpty() {
        var wrap = document.getElementById('thumbnail_preview_wrap');
        var box = wrap && wrap.closest('.image-input');
        var file = document.getElementById('thumbnail_file');
        var path = document.getElementById('thumbnail_path');
        return (!file || !file.files || !file.files.length)
            && (!path || !$.trim(path.value))
            && (!box || box.classList.contains('image-input-empty'));
    }

    function applyVideoFrame(auto) {
        if (!frameVideo || !frameVideo.videoWidth) return;
        var canvas = document.createElement('canvas');
        canvas.width = frameVideo.videoWidth;
        canvas.height = frameVideo.videoHeight;
        canvas.getContext('2d').drawImage(frameVideo, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
            if (!blob) return;
            var file = new File([blob], 'video-frame.jpg', { type: 'image/jpeg' });
            var input = document.getElementById('thumbnail_file');
            if (input && typeof DataTransfer !== 'undefined') {
                var transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            }
            var url = URL.createObjectURL(blob);
            var wrap = document.getElementById('thumbnail_preview_wrap');
            if (wrap) {
                wrap.style.backgroundImage = "url('" + url + "')";
                var box = wrap.closest('.image-input');
                if (box) box.classList.remove('image-input-empty');
            }
            var remove = document.getElementById('thumbnail_remove');
            if (remove) remove.value = '0';
            var path = document.getElementById('thumbnail_path');
            if (path) path.value = '';
            if (!auto && window.toastr) toastr.success('تم اعتماد اللقطة كغلاف');
        }, 'image/jpeg', 0.9);
    }

    function showFrameSource(src, autoCapture) {
        if (!frameVideo || !frameBox || !src) return;
        frameAutoOnce = !!autoCapture && thumbnailIsEmpty();
        if (frameObjectUrl) {
            URL.revokeObjectURL(frameObjectUrl);
            frameObjectUrl = null;
        }
        if (String(src).indexOf('blob:') === 0) frameObjectUrl = src;
        frameBox.classList.remove('d-none');
        frameUse.disabled = true;
        frameSeek.disabled = true;
        frameVideo.src = src;
    }

    function hideFrameSource() {
        if (!frameBox) return;
        frameBox.classList.add('d-none');
        if (frameVideo) frameVideo.removeAttribute('src');
        if (frameObjectUrl) {
            URL.revokeObjectURL(frameObjectUrl);
            frameObjectUrl = null;
        }
    }

    if (frameVideo) {
        frameVideo.addEventListener('loadedmetadata', function () {
            var duration = frameVideo.duration;
            if (!isFinite(duration) || duration <= 0) duration = 1;
            var seekEnd = frameVideo.seekable && frameVideo.seekable.length ? frameVideo.seekable.end(0) : duration;
            var srcNow = frameVideo.currentSrc || '';
            // Some servers do not advertise byte ranges, so the browser cannot seek.
            // Load the same file as a local blob and the slider can move through it.
            if (seekEnd <= 0.05 && srcNow.indexOf('blob:') !== 0) {
                frameTime.textContent = 'جارٍ تجهيز الفيديو لاختيار اللقطة...';
                fetch(srcNow).then(function (response) {
                    if (!response.ok) throw new Error('fetch');
                    return response.blob();
                }).then(function (blob) {
                    showFrameSource(URL.createObjectURL(blob), thumbnailIsEmpty());
                }).catch(function () {
                    frameSeek.disabled = true;
                    frameUse.disabled = false;
                    frameTime.textContent = 'تعذّر التنقل داخل الفيديو — يمكن اعتماد اللقطة الظاهرة فقط';
                });
                return;
            }
            frameSeek.max = String(duration);
            frameSeek.value = '0';
            frameSeek.disabled = false;
            frameUse.disabled = false;
            frameTime.textContent = '0:00 / ' + formatFrameTime(duration);
            if (frameAutoOnce) {
                frameAutoOnce = false;
                framePendingAuto = true;
                var at = Math.min(1, Math.max(0.1, duration * 0.08));
                frameSeek.value = String(at);
                if (Math.abs((frameVideo.currentTime || 0) - at) < 0.05) {
                    framePendingAuto = false;
                    if (thumbnailIsEmpty()) applyVideoFrame(true);
                } else {
                    frameVideo.currentTime = at;
                }
            }
        });
        frameVideo.addEventListener('seeked', function () {
            frameTime.textContent = formatFrameTime(frameVideo.currentTime) + ' / ' + formatFrameTime(frameVideo.duration);
            if (!framePendingAuto) return;
            framePendingAuto = false;
            if (thumbnailIsEmpty()) applyVideoFrame(true);
        });
        frameSeek.addEventListener('input', function () {
            var at = parseFloat(frameSeek.value) || 0;
            frameTime.textContent = formatFrameTime(at) + ' / ' + formatFrameTime(frameVideo.duration);
            if (frameVideo.readyState >= 1) frameVideo.currentTime = at;
        });
        frameUse.addEventListener('click', function () {
            applyVideoFrame(false);
        });
        frameVideo.addEventListener('error', function () {
            hideFrameSource();
        });
    }

    // ---- video/audio picked from the file manager (mutually exclusive with the chunked upload) ----
    var $libPath = $('#library_media_path');
    function setLibraryLabel(path) {
        var name = path ? path.split('/').pop() : '';
        $('#library_media_label').text(name ? 'الملف المختار: ' + name : '').toggleClass('d-none', !name);
        $('#library_media_clear').toggleClass('d-none', !name);
    }
    $libPath.on('change', function () {
        var path = $.trim($libPath.val() || '');
        if (path) {
            var ext = (path.split('.').pop() || '').toLowerCase();
            var allowed = String($libPath.data('allowed') || '').split(',');
            if (allowed.indexOf(ext) === -1) {
                toastr.error('نوع الملف غير مدعوم: .' + ext + ' — المسموح: ' + allowed.join('، '));
                $libPath.val('');
                setLibraryLabel('');
                return;
            }
            // a library pick replaces any chunked upload done in this form
            $('#raw_file_path').val('');
            $('#upload-status').removeClass('text-danger').addClass('text-success')
                .text('سيُستخدم الملف المختار من مدير الملفات — ' + @json(($encryption_enabled ?? true) ? 'يُشفَّر بعد الحفظ' : 'يُنشر مباشرة بدون تشفير بعد الحفظ'));
        }
        setLibraryLabel(path);
        var videoExt = ['mp4', 'mov', 'mkv', 'webm', 'avi', 'm4v'];
        var fileExt = path ? (path.split('.').pop() || '').toLowerCase() : '';
        if (path && videoExt.indexOf(fileExt) !== -1) {
            var url = path.indexOf('http') === 0 ? path : (window.location.origin + '/' + path.replace(/^\/+/, ''));
            showFrameSource(url, true);
        } else {
            hideFrameSource();
        }
    });
    $('#library_media_clear').on('click', function () {
        $libPath.val('').trigger('change');
    });
    setLibraryLabel($.trim($libPath.val() || ''));
    (function () {
        var path = $.trim($libPath.val() || '');
        var fileExt = path ? (path.split('.').pop() || '').toLowerCase() : '';
        var videoExt = ['mp4', 'mov', 'mkv', 'webm', 'avi', 'm4v'];
        if (path && videoExt.indexOf(fileExt) !== -1) {
            var url = path.indexOf('http') === 0 ? path : (window.location.origin + '/' + path.replace(/^\/+/, ''));
            showFrameSource(url, true);
        }
    })();

    var browseBtn = document.getElementById('resumable-browse');
    var dropZone = document.getElementById('resumable-drop');
    if (!browseBtn || typeof Resumable === 'undefined') {
        return;
    }

    var r = new Resumable({
        target: "{{ route('digital_media.upload') }}",
        query: { _token: $('meta[name="csrf-token"]').attr('content') },
        fileType: {!! json_encode(config('digital_media.allowed_extensions')) !!},
        chunkSize: 2 * 1024 * 1024,
        // 2 parallel chunks: fast enough, and fewer simultaneous PHP processes on shared hosting
        // (too many at once is what makes the host reset connections: ERR_HTTP2_PROTOCOL_ERROR)
        simultaneousUploads: 2,
        // No GET "does this chunk exist?" probes: the upload route is POST-only, and the
        // package's chunk naming is internal. Resume relies on the client's chunk state + retries.
        testChunks: false,
        // A chunk that finally fails makes Resumable drop EVERY uploaded chunk (the whole file
        // restarts from zero), so ride out a busy server / dropped connection for ~5 minutes
        // instead of giving up after a few seconds.
        maxChunkRetries: 75,
        chunkRetryInterval: 4000,
        xhrTimeout: 120000,
        // stop immediately on validation/auth errors instead of retrying them
        permanentErrors: [400, 403, 404, 413, 415, 419, 422, 500, 501],
        throttleProgressCallbacks: 1,
        maxFiles: 1,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    if (!r.support) {
        $('#upload-unsupported').removeClass('d-none');
        return;
    }

    r.assignBrowse(browseBtn);
    if (dropZone) {
        r.assignDrop(dropZone);
    }

    r.on('fileAdded', function (file) {
        $('#upload-filename').text(file.fileName);
        var local = file.file;
        if (local && /^video\//.test(local.type || '')) {
            showFrameSource(URL.createObjectURL(local), true);
        } else {
            hideFrameSource();
        }
        if (window.MediaUploadTray) {
            if (window.__mediaPendingJob && MediaUploadTray.cancel) {
                MediaUploadTray.cancel(window.__mediaPendingJob);
            }
            var jobId = MediaUploadTray.enqueue(local || file.file, {
                label: ($('input[name="title_ar"]').val() || file.fileName || '').trim()
            });
            if (jobId) {
                window.__mediaPendingJob = jobId;
                $('#upload-status').removeClass('text-danger text-success').addClass('text-primary')
                    .text('الرفع يعمل في الخلفية أسفل يسار الشاشة. احفظ الخصائص الآن ويمكنك إضافة مورد آخر أثناء الرفع.');
                try { r.removeFile(file); } catch (e) {}
                return;
            }
        }
        $('#upload-progress-wrap').removeClass('d-none');
        $('#upload-progress-bar').css('width', '0%').attr('aria-valuenow', 0);
        $('#upload-progress-text').text('0%');
        r.upload();
    });

    var retryAt = null; // progress when a retry started; cleared once real progress resumes
    r.on('fileProgress', function (file) {
        var pct = Math.floor(file.progress() * 100);
        $('#upload-progress-bar').css('width', pct + '%').attr('aria-valuenow', pct);
        $('#upload-progress-text').text(pct + '%');
        if (retryAt !== null && file.progress() > retryAt + 0.005) {
            retryAt = null;
            $('#upload-status').removeClass('text-warning').text('');
        }
    });

    // a chunk is being re-sent (server busy / connection dropped): say so, the upload is not stuck
    r.on('fileRetry', function (file) {
        retryAt = file.progress();
        $('#upload-status').removeClass('text-success text-danger').addClass('text-warning')
            .text('الاتصال بالخادم متقطّع — تتم إعادة المحاولة تلقائياً، لا تغلق الصفحة…');
    });

    r.on('fileSuccess', function (file, message) {
        var res = {};
        try { res = JSON.parse(message); } catch (e) {}
        if (res.path) {
            $('#raw_file_path').val(res.path);
            $libPath.val('');
            setLibraryLabel('');
            $('#upload-status').removeClass('text-danger').addClass('text-success')
                .text('تم الرفع بنجاح — ' + @json(($encryption_enabled ?? true) ? 'سيتم التشفير بعد الحفظ' : 'سيُنشر مباشرة بدون تشفير بعد الحفظ'));
            toastr.success('تم رفع الملف بنجاح');
        } else {
            $('#upload-status').removeClass('text-success').addClass('text-danger')
                .text(res.message || 'فشل حفظ الملف');
        }
    });

    r.on('fileError', function (file, message) {
        var res = {};
        try { res = JSON.parse(message); } catch (e) {}
        var text = res.message
            ? 'خطأ في الرفع: ' + res.message
            : 'خطأ في الرفع — ستُستأنف المحاولة تلقائياً عند عودة الاتصال';
        $('#upload-status').removeClass('text-success text-warning').addClass('text-danger').text(text)
            .append(' — ', $('<a target="_blank" rel="noopener" class="fw-bold">').attr('href', "{{ route('digital_media.health') }}").text('فحص الخادم لمعرفة السبب'));
        toastr.error('خطأ في رفع الملف');
    });

    // Resume after a longer outage: errored chunks are not picked up by upload(), so retry the file
    window.addEventListener('online', function () {
        if (r.isUploading()) return;
        var files = r.files;
        if (files.length && !files[0].isComplete()) {
            toastr.info('تمت استعادة الاتصال — استئناف الرفع');
            files[0].retry();
        }
    });

    $('#media-item-form').on('submit', function (e) {
        if (!window.MediaUploadTray || !window.__mediaPendingJob) return;
        if ($('input[name="source_type"]:checked').val() === 'external') return;
        e.preventDefault();
        var form = this;
        var $btn = $(form).find('[type="submit"]');
        $btn.prop('disabled', true);
        var data = new FormData(form);
        data.append('defer_upload', '1');
        fetch(form.action, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        }).then(function (res) {
            return res.json().then(function (body) { return { ok: res.ok, body: body }; });
        }).then(function (result) {
            if (!result.ok || !result.body || !result.body.ok) {
                $btn.prop('disabled', false);
                var msg = (result.body && result.body.message) || 'تعذّر حفظ الخصائص';
                if (window.toastr) toastr.error(msg);
                $('#upload-status').removeClass('text-primary').addClass('text-danger').text(msg);
                return;
            }
            var title = $.trim($('input[name="title_ar"]').val() || '') || result.body.title;
            MediaUploadTray.bind(window.__mediaPendingJob, result.body.id, title);
            window.__mediaPendingJob = null;
            window.location = result.body.add_url;
        }).catch(function () {
            $btn.prop('disabled', false);
            if (window.toastr) toastr.error('تعذّر حفظ الخصائص');
        });
    });
})();
</script>
