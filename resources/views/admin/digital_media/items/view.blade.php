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
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title flex-wrap gap-3">
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5"><span class="path1"></span><span class="path2"></span></i>
                <input type="text" name="name" class="form-control form-control-solid w-200px ps-12 searchable" placeholder="بحث بالعنوان">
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
@endsection

@push('scripts')
<link href="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
<script src="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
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
    $(document).on('click', ".delete", function () {
        $.post("{{ route('digital_media.items.delete') }}", { id: $("#delete_id").val() })
            .done(function (data) { toastr[data.status](data.message); oTable.draw(); });
    });
});
</script>
@endpush
