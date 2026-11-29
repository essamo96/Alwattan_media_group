<script src="https://cdn.jsdelivr.net/npm/resumablejs@1.1.0/resumable.min.js"></script>
<script>
(function () {
    function toggleSource() {
        var source = $('input[name="source_type"]:checked').val();
        if (source === 'external') {
            $('#source_external').removeClass('d-none');
            $('#source_upload').addClass('d-none');
        } else {
            $('#source_external').addClass('d-none');
            $('#source_upload').removeClass('d-none');
        }
    }
    $('input[name="source_type"]').on('change', toggleSource);
    toggleSource();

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
    });
    $('#library_media_clear').on('click', function () {
        $libPath.val('').trigger('change');
    });
    setLibraryLabel($.trim($libPath.val() || ''));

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
        simultaneousUploads: 3,
        // No GET "does this chunk exist?" probes: the upload route is POST-only, and the
        // package's chunk naming is internal. Resume relies on the client's chunk state + retries.
        testChunks: false,
        maxChunkRetries: 5,
        chunkRetryInterval: 3000,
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
        $('#upload-progress-wrap').removeClass('d-none');
        $('#upload-progress-bar').css('width', '0%').attr('aria-valuenow', 0);
        $('#upload-progress-text').text('0%');
        r.upload();
    });

    r.on('fileProgress', function (file) {
        var pct = Math.floor(file.progress() * 100);
        $('#upload-progress-bar').css('width', pct + '%').attr('aria-valuenow', pct);
        $('#upload-progress-text').text(pct + '%');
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
        $('#upload-status').removeClass('text-success').addClass('text-danger').text(text);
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
})();
</script>
