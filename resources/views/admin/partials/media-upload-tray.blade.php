@if(auth('admin')->check())
<script>
    window.MediaUploadConfig = {
        uploadUrl: @json(route('digital_media.upload')),
        attachUrl: @json(route('digital_media.items.attach')),
        workerUrl: @json(asset('admin/media-upload-sw.js')),
        chunkSize: {{ \App\Support\ResumableUpload::chunkBytes() }},
        parallel: {{ \App\Support\ResumableUpload::parallelUploads() }}
    };
</script>
<script src="{{ asset_v('assets/js/media-upload-tray.js') }}"></script>
@endif
