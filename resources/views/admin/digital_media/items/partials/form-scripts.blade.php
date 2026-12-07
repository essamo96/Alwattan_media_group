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
            // a library pick replaces any upload done in this form
            if (window.cancelMediaUpload) window.cancelMediaUpload();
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
    if (!browseBtn) {
        return;
    }

    var token = $('meta[name="csrf-token"]').attr('content');
    var savedLabel = @json(($encryption_enabled ?? true) ? 'سيتم التشفير بعد الحفظ' : 'سيُنشر مباشرة بدون تشفير بعد الحفظ');
    var uploading = false;
    var chunking = false;
    var currentXhr = null;
    var uploadStarted = 0;
    var $submit = $('#media-item-form').find('[type="submit"]');

    var r = null;
    if (typeof Resumable !== 'undefined') {
        r = new Resumable({
            target: "{{ route('digital_media.upload') }}",
            query: { _token: token },
            fileType: {!! json_encode(config('digital_media.allowed_extensions')) !!},
            chunkSize: {{ \App\Support\ResumableUpload::chunkBytes() }},
            simultaneousUploads: {{ \App\Support\ResumableUpload::parallelUploads() }},
            testChunks: false,
            maxFileSize: {{ \App\Support\ResumableUpload::MAX_BYTES }},
            maxFileSizeErrorCallback: function () {
                failUpload('الحد الأعلى للملف 5 جيجابايت');
            },
            generateUniqueIdentifier: function (file) {
                var raw = String((file && file.name) || 'file');
                var hash = 0;
                var i;
                for (i = 0; i < raw.length; i++) {
                    hash = ((hash << 5) - hash + raw.charCodeAt(i)) | 0;
                }
                var name = raw.replace(/[^A-Za-z0-9_-]/g, '').slice(0, 40);
                return String(file.size) + '-' + (hash >>> 0).toString(16) + (name ? ('-' + name) : '');
            },
            maxChunkRetries: 1000,
            chunkRetryInterval: 8000,
            xhrTimeout: 0,
            permanentErrors: [400, 403, 404, 415, 419, 422, 501],
            throttleProgressCallbacks: 1,
            maxFiles: 1,
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        if (!r.support) {
            r = null;
        }
    }

    function formatSize(bytes) {
        bytes = Math.max(0, Number(bytes) || 0);
        if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2) + ' جيجابايت';
        return (bytes / 1048576).toFixed(1) + ' ميغابايت';
    }

    function rateLabel(loaded) {
        var seconds = uploadStarted ? (Date.now() - uploadStarted) / 1000 : 0;
        if (seconds < 2 || !loaded) return '';
        return ' — ' + formatSize(loaded / seconds) + '/ث';
    }

    function setProgress(pct, loaded, total) {
        $('#upload-progress-wrap').removeClass('d-none');
        $('#upload-progress-bar').css('width', pct + '%').attr('aria-valuenow', pct);
        $('#upload-progress-text').text(total ? (pct + '% — ' + formatSize(loaded) + ' من ' + formatSize(total) + rateLabel(loaded)) : (pct + '%'));
    }

    function setBusy(on) {
        uploading = on;
        $submit.prop('disabled', on);
    }

    function previewFile(file) {
        $('#upload-filename').text(file.name || '');
        if (file && /^video\//.test(file.type || '')) {
            showFrameSource(URL.createObjectURL(file), true);
        } else {
            hideFrameSource();
        }
    }

    function finishUpload(res) {
        setBusy(false);
        currentXhr = null;
        chunking = false;
        $('#raw_file_path').val(res.path);
        $libPath.val('');
        setLibraryLabel('');
        setProgress(100);
        $('#upload-status').removeClass('text-danger text-primary text-warning').addClass('text-success')
            .text('تم الرفع بنجاح — ' + savedLabel);
        if (window.toastr) toastr.success('تم رفع الملف بنجاح');
    }

    function failUpload(text) {
        setBusy(false);
        currentXhr = null;
        chunking = false;
        $('#upload-status').removeClass('text-success text-primary text-warning').addClass('text-danger').text(text);
        if (window.toastr) toastr.error('خطأ في رفع الملف');
    }

    window.cancelMediaUpload = function () {
        if (currentXhr) {
            try { currentXhr.abort(); } catch (e) {}
            currentXhr = null;
        }
        if (r) {
            try { r.cancel(); } catch (e) {}
        }
        setBusy(false);
        chunking = false;
    };

    function begin(file) {
        if (!file) return;
        if (uploading) {
            if (window.toastr) toastr.info('يتم رفع ملف الآن. انتظر اكتماله، المحتوى يُرفع واحداً في كل مرة.');
            return;
        }
        if (!r) {
            failUpload('المتصفح لا يدعم رفع هذا الملف.');
            return;
        }
        previewFile(file);
        $('#raw_file_path').val('');
        uploadStarted = Date.now();
        setProgress(0);
        $('#upload-status').removeClass('text-danger text-success text-warning').addClass('text-primary')
            .text('جاري رفع هذا الملف إلى السيرفر. انتظر اكتماله، ولا تختر ملفاً آخر.');
        setBusy(true);
        chunking = true;
        try { r.cancel(); } catch (e) {}
        r.addFile(file);
    }

    var fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.accept = 'video/*,audio/*,.mp4,.mov,.mkv,.webm,.avi,.m4v,.mp3,.wav,.aac,.m4a,.ogg,.flac';
    fileInput.style.display = 'none';
    document.body.appendChild(fileInput);
    browseBtn.addEventListener('click', function (e) {
        e.preventDefault();
        if (uploading) {
            if (window.toastr) toastr.info('يتم رفع ملف الآن. انتظر اكتماله، المحتوى يُرفع واحداً في كل مرة.');
            return;
        }
        fileInput.click();
    });
    fileInput.addEventListener('change', function () {
        var file = fileInput.files && fileInput.files[0];
        fileInput.value = '';
        if (file) begin(file);
    });
    if (dropZone) {
        ['dragenter', 'dragover'].forEach(function (name) {
            dropZone.addEventListener(name, function (e) {
                e.preventDefault();
            });
        });
        dropZone.addEventListener('drop', function (e) {
            e.preventDefault();
            var file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (file) begin(file);
        });
    }

    if (r) {
        function revive(file) {
            var i;
            var chunk;
            if (!file || !file.chunks) return;
            for (i = 0; i < file.chunks.length; i++) {
                chunk = file.chunks[i];
                if (chunk.status && chunk.status() === 'error') {
                    chunk.retries = 0;
                    chunk.pendingRetry = false;
                    chunk.xhr = null;
                }
            }
        }
        function markReceived(file, next) {
            var i;
            var chunk;
            for (i = 0; i < file.chunks.length; i++) {
                chunk = file.chunks[i];
                if ((chunk.offset + 1) >= next) break;
                chunk.tested = true;
                chunk.preprocessState = 2;
                chunk.xhr = { readyState: 4, status: 200, responseText: '' };
            }
        }
        r.on('fileAdded', function (file) {
            if (!chunking) {
                try { r.removeFile(file); } catch (e) {}
                return;
            }
            if (file.file) previewFile(file.file);
            var params = [
                'resumableIdentifier=' + encodeURIComponent(file.uniqueIdentifier),
                'resumableChunkSize=' + r.getOpt('chunkSize'),
                'resumableTotalChunks=' + file.chunks.length,
                'resumableTotalSize=' + file.size
            ];
            var xhr = new XMLHttpRequest();
            xhr.open('GET', @json(route('digital_media.upload.probe')) + '?' + params.join('&'));
            xhr.withCredentials = true;
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.onload = function () {
                var body = {};
                try { body = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                if (xhr.status === 200 && body.blocked) {
                    failUpload(body.message || 'هذا الملف يُرفع من الصفحة المفتوحة. لا تُحدّثها.');
                    return;
                }
                if (xhr.status === 200 && body.path) {
                    finishUpload(body);
                    return;
                }
                var next = parseInt(body.next, 10) || 1;
                if (next > 1) markReceived(file, next);
                var loaded = Math.round(file.progress() * file.size);
                setProgress(Math.floor(file.progress() * 100), loaded, file.size);
                $('#upload-status').removeClass('text-danger text-success text-warning').addClass('text-primary')
                    .text(next > 1
                        ? ('استئناف الرفع من ' + formatSize(loaded) + ' — الجزء الذي وصل يبقى')
                        : 'جاري الرفع. إذا انقطع الإنترنت يُكمل وحده.');
                r.upload();
            };
            xhr.onerror = function () { r.upload(); };
            xhr.send();
        });
        r.on('fileProgress', function (file) {
            var loaded = Math.round(file.progress() * file.size);
            setProgress(Math.floor(file.progress() * 100), loaded, file.size);
            $('#upload-status').removeClass('text-danger text-success text-warning').addClass('text-primary')
                .text('جاري الرفع ' + formatSize(loaded) + ' من ' + formatSize(file.size) + '. لا تختر ملفاً آخر.');
        });
        r.on('fileRetry', function () {
            var offline = typeof navigator !== 'undefined' && navigator.onLine === false;
            $('#upload-status').removeClass('text-success text-danger').addClass('text-warning')
                .text(offline
                    ? 'انقطع الإنترنت، لذلك تعذّر الوصول إلى الموقع. اترك الصفحة مفتوحة. عند عودة الاتصال يُكمل الرفع من آخر جزء وصل.'
                    : 'تعذّر إرسال جزء واحد، وتتم إعادة المحاولة. لا تغلق الصفحة.');
        });
        r.on('fileSuccess', function (file, message) {
            var res = {};
            try { res = JSON.parse(message); } catch (e) {}
            if (res.path) finishUpload(res);
            else failUpload(res.message || 'فشل حفظ الملف');
        });
        r.on('fileError', function (file, message) {
            var res = {};
            try { res = JSON.parse(message); } catch (e) {}
            if (res && res.message) {
                failUpload('خطأ في الرفع: ' + res.message);
                return;
            }
            revive(file);
            $('#upload-status').removeClass('text-success text-danger').addClass('text-warning')
                .text('انقطع الاتصال قبل اكتمال هذا الجزء. ما وصل يبقى. اترك الصفحة مفتوحة.');
            if (typeof navigator !== 'undefined' && navigator.onLine) {
                setTimeout(function () {
                    if (chunking && r) r.upload();
                }, 2000);
            }
        });
        window.addEventListener('offline', function () {
            if (!chunking) return;
            $('#upload-status').removeClass('text-success text-danger').addClass('text-warning')
                .text('انقطع الإنترنت. اترك الصفحة مفتوحة. الأجزاء التي وصلت تبقى.');
        });
        window.addEventListener('online', function () {
            if (!chunking || !r) return;
            var files = r.files;
            if (!files.length || files[0].isComplete()) return;
            revive(files[0]);
            if (r.isUploading()) return;
            if (window.toastr) toastr.info('تمت استعادة الاتصال — استئناف الرفع');
            r.upload();
        });
    }

    $('#media-item-form').on('submit', function (e) {
        if (!uploading) return;
        e.preventDefault();
        if (window.toastr) toastr.warning('انتظر اكتمال رفع هذا الملف قبل الحفظ.');
    });
})();
</script>
