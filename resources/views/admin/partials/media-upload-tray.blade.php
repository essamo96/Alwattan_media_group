@if(auth('admin')->check())
<script>
    window.MediaUploadConfig = {
        uploadUrl: @json(route('digital_media.upload')),
        attachUrl: @json(route('digital_media.items.attach')),
        workerUrl: @json(asset('admin/media-upload-sw.js'))
    };
</script>
<script src="{{ asset('assets/js/media-upload-tray.js') }}?v=1"></script>
@endif
