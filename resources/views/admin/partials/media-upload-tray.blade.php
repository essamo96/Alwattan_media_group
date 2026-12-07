@if(auth('admin')->check())
<script>
    // Background multi-file uploads are off: one piece of content is uploaded
    // on its own page. Drop any service worker left from the previous uploader.
    if (navigator.serviceWorker && navigator.serviceWorker.getRegistrations) {
        navigator.serviceWorker.getRegistrations().then(function (regs) {
            regs.forEach(function (reg) {
                var worker = reg.active || reg.installing || reg.waiting;
                var url = worker && worker.scriptURL ? worker.scriptURL : '';
                if (url.indexOf('media-upload-sw.js') !== -1) {
                    reg.unregister();
                }
            });
        });
    }
</script>
@endif
