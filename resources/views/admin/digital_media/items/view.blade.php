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
        <p class="text-muted fs-7 mb-4">اسحب الصفوف لإعادة الترتيب (SortableJS).</p>
        <table class="table align-middle table-row-dashed table-hover fs-6 gy-5" id="media_items_table">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th></th>
                    <th>#</th>
                    <th>العنوان</th>
                    <th>التصنيف</th>
                    <th>النوع</th>
                    <th>المصدر</th>
                    <th>الحالة</th>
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
            }
        },
        order: [],
        columnDefs: [{ targets: "_all", defaultContent: "" }],
        columns: [
            { data: "sort_handle", orderable: false, searchable: false, width: "40px" },
            { data: "", orderable: false, searchable: false },
            { data: "title_ar" },
            { data: "category" },
            { data: "media_type" },
            { data: "source_type" },
            { data: "status" },
            { data: "actions", orderable: false, searchable: false }
        ],
        drawCallback: function () {
            oTable.column(1).nodes().each(function (cell, i) {
                cell.innerHTML = (parseInt(oTable.page.info().start)) + i + 1;
            });
            if (window.KTMenu) { KTMenu.createInstances(); }
            initSortable();
        }
    });

    function initSortable() {
        var el = document.getElementById('media_items_sortable');
        if (!el) return;
        if (el._sortable) { el._sortable.destroy(); }
        el._sortable = Sortable.create(el, {
            handle: '.sort-handle',
            animation: 150,
            onEnd: function () {
                var order = [];
                $('#media_items_sortable .sort-handle').each(function () {
                    order.push($(this).data('id'));
                });
                $.post("{{ route('digital_media.items.sort') }}", { order: order })
                    .done(function (data) { toastr[data.status](data.message); });
            }
        });
    }

    $('.searchable, .searchable-select').on('input change', function (e) { e.preventDefault(); oTable.draw(); });
    $(document).on('click', ".delete", function () {
        $.post("{{ route('digital_media.items.delete') }}", { id: $("#delete_id").val() })
            .done(function (data) { toastr[data.status](data.message); oTable.draw(); });
    });
});
</script>
@endpush
