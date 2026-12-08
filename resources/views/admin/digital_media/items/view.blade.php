@extends('layouts.admin')

@section('title', 'وسائط الإعلام الرقمي')

@section('page-title')
وسائط الإعلام الرقمي
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">الإعلام الرقمي</li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">الوسائط</li>
@endsection

@section('content')
@can('admin.digital_media_items.edit')
@if(($optimize_pending ?? collect())->isNotEmpty())
{{-- فيديوهات بالصيغة القديمة (بطيئة البدء على الإنترنت الضعيف): تجهيزها هنا يغني عن أوامر السيرفر --}}
<div class="alert alert-dismissible bg-light-warning border border-warning border-dashed d-flex flex-column flex-sm-row align-items-sm-center p-5 mb-6" id="optimize-box">
    <i class="ki-duotone ki-rocket fs-2hx text-warning me-4 mb-3 mb-sm-0"><span class="path1"></span><span class="path2"></span></i>
    <div class="d-flex flex-column pe-0 pe-sm-10 flex-grow-1">
        <h5 class="mb-1">{{ $optimize_pending->count() }} فيديو بحاجة لتجهيز للتشغيل السريع</h5>
        <span class="fs-7 text-gray-700">
            هذه الفيديوهات بصيغة قديمة تتأخر في البدء على الإنترنت الضعيف. التجهيز يقسّمها لمقاطع صغيرة متساوية بعدة جودات
            (أخفّها 144p و240p للاتصال الضعيف) مع الحفاظ على التشفير، وتبقى تعمل بنسختها الحالية أثناء التجهيز.
            قد يستغرق كل فيديو بضع دقائق؛ أبقِ هذه الصفحة مفتوحة.
        </span>
        <div class="fs-7 mt-3 d-none" id="optimize-progress"></div>
    </div>
    <button type="button" class="btn btn-warning ms-sm-auto mt-3 mt-sm-0 text-nowrap" id="optimize-all"
        data-items='@json($optimize_pending)'>
        <span class="indicator-label">تجهيز الكل</span>
        <span class="indicator-progress">جارٍ التجهيز… <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
    </button>
</div>
@endif
@endcan
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title flex-wrap gap-3">
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5"><span class="path1"></span><span class="path2"></span></i>
                <input type="text" name="name" class="form-control form-control-solid w-200px ps-12 searchable" placeholder="بحث بالعنوان">
            </div>
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5"><span class="path1"></span><span class="path2"></span></i>
                <input type="text" name="subtitle" class="form-control form-control-solid w-220px ps-12 searchable" placeholder="بحث بالعنوان الفرعي">
            </div>
            <select name="category_id" class="form-select form-select-solid w-200px searchable-select">
                <option value="">كل التصنيفات</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name_ar }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select form-select-solid w-150px searchable-select">
                <option value="">كل الحالات</option>
                <option value="draft">مسودة</option>
                <option value="processing">قيد المعالجة</option>
                <option value="published">منشور</option>
                <option value="failed">فشل</option>
            </select>
            <label class="form-check form-check-sm form-check-custom form-check-solid mb-0">
                <input class="form-check-input" type="checkbox" id="hero_only" value="1">
                <span class="form-check-label fs-7">سلايدر الواجهة فقط</span>
            </label>
        </div>
        @can('admin.digital_media_items.add')
        <div class="card-toolbar">
            <a href="{{ route('digital_media.items.add') }}" class="btn btn-primary">
                <i class="ki-duotone ki-plus fs-2"></i> إضافة وسيط
            </a>
        </div>
        @endcan
    </div>
    <div class="card-body pt-0">
        @include('admin.layout.error')
        <p class="text-muted fs-7 mb-4" id="media-sort-hint">اسحب المقبض لترتيب الظهور في قوائم الوسائط. رقم «الظهور» لقائمة الموقع، ورقم «السلايدر» لترتيب فيديوهات الواجهة. الرقم الأصغر يظهر أولاً، ويُحفظ مباشرة.</p>
        <table class="table align-middle table-row-dashed table-hover fs-6 gy-5" id="media_items_table">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th></th>
                    <th>الغلاف</th>
                    <th>العنوان</th>
                    <th>العنوان الفرعي</th>
                    <th>التصنيف</th>
                    <th>النوع</th>
                    <th>المصدر</th>
                    <th>الحالة</th>
                    <th>الترتيب</th>
                    <th class="text-end">الأوامر</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600" id="media_items_sortable"></tbody>
        </table>
    </div>
</div>
@endsection

@section('modals')
@include('layouts.partials.confirm-modal')
<div id="media-preview-modal" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h4 class="modal-title mb-0" id="media-preview-title">معاينة</h4>
                    <div class="text-muted fs-7" id="media-preview-subtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body p-0 bg-dark">
                <div id="media-preview-stage" class="d-flex align-items-center justify-content-center" style="min-height:240px;">
                    <video id="media-preview-video" class="d-none w-100" style="max-height:70vh;background:#000;" controls playsinline></video>
                    <iframe id="media-preview-frame" class="d-none w-100 border-0" style="height:70vh;background:#000;" allow="autoplay; fullscreen; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                    <p id="media-preview-note" class="text-white text-center px-6 py-10 mb-0 d-none"></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// "تجهيز الكل": one request per video, in order, so a long video never hits a single huge request
(function () {
    var btn = document.getElementById('optimize-all');
    if (!btn) return;
    var box = document.getElementById('optimize-progress');
    var url = @json(route('digital_media.items.optimize', ['id' => '__ID__']));
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    function line(html) { box.classList.remove('d-none'); box.insertAdjacentHTML('beforeend', '<div>' + html + '</div>'); }
    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    btn.addEventListener('click', function () {
        var items = JSON.parse(btn.getAttribute('data-items') || '[]');
        var done = 0, failed = 0;
        btn.setAttribute('data-kt-indicator', 'on');
        btn.disabled = true;
        (function next(k) {
            if (k >= items.length) {
                btn.removeAttribute('data-kt-indicator');
                line('<strong>' + (failed ? ('اكتمل مع ' + failed + ' تعذّر تجهيزها (تبقى تعمل بنسختها الحالية).') : 'تم تجهيز كل الفيديوهات ✓') + '</strong>');
                if (window.jQuery && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable('#media_items_table')) {
                    jQuery('#media_items_table').DataTable().ajax.reload(null, false);
                }
                return;
            }
            var it = items[k];
            line('<span class="text-gray-600">(' + (k + 1) + '/' + items.length + ') ' + esc(it.title) + '…</span>');
            fetch(url.replace('__ID__', encodeURIComponent(it.id)), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (res) {
                var ok = res.status === 'success';
                ok ? done++ : failed++;
                box.lastElementChild.innerHTML = (ok ? '<span class="text-success">✓</span> ' : '<span class="text-danger">✗</span> ')
                    + esc(it.title) + ' <span class="text-gray-600">— ' + esc(ok ? res.after : res.message) + '</span>';
            }).catch(function () {
                failed++;
                box.lastElementChild.innerHTML = '<span class="text-warning">…</span> ' + esc(it.title)
                    + ' <span class="text-gray-600">— انقطع الاتصال قبل انتهاء الطلب؛ قد يكون التجهيز مستمراً على السيرفر. حدّث الصفحة بعد دقائق.</span>';
            }).then(function () { next(k + 1); });
        })(0);
    });
})();
</script>
<link href="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
<script src="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.7/dist/hls.min.js"></script>
<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
    $('#confirm').on('show.bs.modal', function (e) {
        $("#delete_id").val($(e.relatedTarget).data('href'));
    });

    var oTable = $('#media_items_table').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        language: {
            processing: "جاري التحميل...",
            lengthMenu: "إظهار _MENU_ عنصر",
            zeroRecords: "لا توجد بيانات مطابقة",
            info: "عرض _START_ إلى _END_ من أصل _TOTAL_ عنصر",
            infoEmpty: "لا توجد بيانات",
            infoFiltered: "(منتقاة من أصل _MAX_ عنصر)",
            search: "بحث:",
            paginate: { first: "الأول", previous: "السابق", next: "التالي", last: "الأخير" }
        },
        pageLength: 25,
        ajax: {
            url: "{{ route('digital_media.items.list') }}",
            data: function (d) {
                d.name = $('input[name="name"]').val();
                d.subtitle = $('input[name="subtitle"]').val();
                d.category_id = $('select[name="category_id"]').val();
                d.status = $('select[name="status"]').val();
                d.hero_only = $('#hero_only').is(':checked') ? 1 : 0;
            }
        },
        ordering: false,
        columnDefs: [{ targets: "_all", defaultContent: "" }],
        columns: [
            { data: "sort_handle", orderable: false, searchable: false, width: "40px" },
            { data: "thumbnail", orderable: false, searchable: false, width: "100px" },
            { data: "title_ar" },
            { data: "subtitle", orderable: false },
            { data: "category" },
            { data: "media_type" },
            { data: "source_type" },
            { data: "status" },
            { data: "ordering", orderable: false, searchable: false },
            { data: "actions", orderable: false, searchable: false }
        ],
        drawCallback: function () {
            if (window.KTMenu) { KTMenu.createInstances(); }
            initSortable();
        }
    });

    function sortField() {
        return $('#hero_only').is(':checked') ? 'hero_sort_order' : 'sort_order';
    }

    function initSortable() {
        var el = document.getElementById('media_items_sortable');
        if (!el || typeof Sortable === 'undefined') return;
        if (el._sortable) { el._sortable.destroy(); }
        el._sortable = Sortable.create(el, {
            handle: '.sort-handle',
            animation: 150,
            onEnd: function (evt) {
                if (evt.oldIndex === evt.newIndex) return;
                var order = [];
                $('#media_items_sortable .sort-handle').each(function () {
                    order.push($(this).data('id'));
                });
                $.post("{{ route('digital_media.items.sort') }}", {
                    order: order,
                    field: sortField(),
                    start: oTable.page.info().start
                }).done(function (data) {
                    toastr[data.status](data.message);
                    if (data.status === 'success') oTable.draw(false);
                });
            }
        });
    }

    $('#hero_only').on('change', function () {
        $('#media-sort-hint').text(this.checked
            ? 'تعرض فيديوهات السلايدر فقط. اسحب الصفوف أو غيّر رقم «السلايدر»؛ الأصغر يظهر أولاً في الواجهة.'
            : 'اسحب المقبض لترتيب الظهور في قوائم الوسائط. رقم «الظهور» لقائمة الموقع، ورقم «السلايدر» لترتيب فيديوهات الواجهة. الرقم الأصغر يظهر أولاً، ويُحفظ مباشرة.');
        oTable.page.len(this.checked ? 100 : 25).draw();
    });

    $(document).on('change', '.media-order-input', function () {
        var $input = $(this);
        $.post("{{ route('digital_media.items.sort') }}", {
            id: $input.data('id'),
            field: $input.data('field'),
            value: $input.val()
        }).done(function (data) {
            toastr[data.status](data.message);
            if (data.status === 'success') oTable.draw(false);
        });
    });

    $('.searchable, .searchable-select').on('input change', function (e) { e.preventDefault(); oTable.draw(); });

    var previewHls = null;
    function stopMediaPreview() {
        if (previewHls) {
            try { previewHls.destroy(); } catch (err) {}
            previewHls = null;
        }
        var video = document.getElementById('media-preview-video');
        if (video) {
            video.pause();
            video.removeAttribute('src');
            video.load();
            video.classList.add('d-none');
        }
        var frame = document.getElementById('media-preview-frame');
        if (frame) {
            frame.src = 'about:blank';
            frame.classList.add('d-none');
            frame.style.maxWidth = '';
            frame.style.height = '70vh';
        }
        $('#media-preview-note').addClass('d-none').text('');
    }
    $('#media-preview-modal').on('hidden.bs.modal', stopMediaPreview);
    $(document).on('click', '.media-preview', function () {
        var url = $(this).attr('data-preview-url');
        if (!url) return;
        stopMediaPreview();
        $('#media-preview-title').text('جاري التحميل…');
        $('#media-preview-subtitle').text('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('media-preview-modal')).show();
        $.getJSON(url).done(function (data) {
            $('#media-preview-title').text(data.title || 'معاينة');
            $('#media-preview-subtitle').text(data.subtitle || '');
            if (!data.ok || !data.url || data.kind === 'link' || data.kind === 'none') {
                $('#media-preview-note').removeClass('d-none').text(data.message || 'لا تتوفر معاينة لهذا الوسيط.');
                return;
            }
            if (data.kind === 'embed') {
                var frame = document.getElementById('media-preview-frame');
                frame.src = data.url;
                if (data.orientation === 'portrait') {
                    frame.style.maxWidth = '420px';
                    frame.style.height = '74vh';
                }
                frame.classList.remove('d-none');
                return;
            }
            var video = document.getElementById('media-preview-video');
            video.classList.remove('d-none');
            if (data.poster) video.poster = data.poster;
            if (data.kind === 'hls' && window.Hls && Hls.isSupported()) {
                previewHls = new Hls({ xhrSetup: function (xhr) { xhr.withCredentials = true; } });
                previewHls.loadSource(data.url);
                previewHls.attachMedia(video);
                previewHls.on(Hls.Events.MANIFEST_PARSED, function () { video.play().catch(function () {}); });
            } else {
                if (data.mime) video.setAttribute('type', data.mime);
                video.src = data.url;
                video.play().catch(function () {});
            }
        }).fail(function () {
            $('#media-preview-title').text('معاينة');
            $('#media-preview-note').removeClass('d-none').text('تعذّر تحميل المعاينة.');
        });
    });
    $(document).on('click', '.media-copy', function () {
        var data = {};
        try { data = JSON.parse($(this).attr('data-copy') || '{}'); } catch (err) { data = {}; }
        var parts = [];
        if (data.title) parts.push(data.title);
        if (data.description) parts.push(data.description);
        if (data.url) parts.push(data.url);
        var text = parts.join('\n\n');
        var done = function () { if (window.toastr) toastr.success('تم نسخ العنوان والوصف ورابط المعاينة'); };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(function () {
                var area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.left = '-9999px';
                document.body.appendChild(area);
                area.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(area);
                done();
            });
            return;
        }
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.left = '-9999px';
        document.body.appendChild(area);
        area.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(area);
        done();
    });
    $(document).on('click', ".delete", function () {
        $.post("{{ route('digital_media.items.delete') }}", { id: $("#delete_id").val() })
            .done(function (data) { toastr[data.status](data.message); oTable.draw(); });
    });
});
</script>
@endpush
