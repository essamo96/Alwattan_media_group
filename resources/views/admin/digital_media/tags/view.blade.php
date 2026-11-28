@extends('layouts.admin')

@section('title', 'وسوم الإعلام الرقمي')

@section('page-title')
وسوم الإعلام الرقمي
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">الإعلام الرقمي</li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">الوسوم</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5"><span class="path1"></span><span class="path2"></span></i>
                <input type="text" name="name" class="form-control form-control-solid w-250px ps-12 searchable" placeholder="بحث بالاسم">
            </div>
        </div>
        @can('admin.digital_media_tags.add')
        <div class="card-toolbar">
            <a href="{{ route('digital_media.tags.add') }}" class="btn btn-primary">
                <i class="ki-duotone ki-plus fs-2"></i> إضافة وسم
            </a>
        </div>
        @endcan
    </div>
    <div class="card-body pt-0">
        @include('admin.layout.error')
        <table class="table align-middle table-row-dashed table-hover fs-6 gy-5" id="media_tags_table">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th>#</th>
                    <th>الاسم عربي</th>
                    <th>الاسم إنجليزي</th>
                    <th>Slug</th>
                    <th class="text-end">الأوامر</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600"></tbody>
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
<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
    $('#confirm').on('show.bs.modal', function (e) {
        $("#delete_id").val($(e.relatedTarget).data('href'));
    });

    var oTable = $('#media_tags_table').DataTable({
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
            url: "{{ route('digital_media.tags.list') }}",
            data: function (d) { d.name = $('input[name="name"]').val(); }
        },
        order: [[1, 'asc']],
        columnDefs: [{ targets: "_all", defaultContent: "" }],
        columns: [
            { data: "", orderable: false, searchable: false },
            { data: "name_ar" },
            { data: "name_en" },
            { data: "slug" },
            { data: "actions", orderable: false, searchable: false }
        ],
        drawCallback: function () {
            oTable.column(0).nodes().each(function (cell, i) {
                cell.innerHTML = (parseInt(oTable.page.info().start)) + i + 1;
            });
            if (window.KTMenu) { KTMenu.createInstances(); }
        }
    });

    $('.searchable').on('input', function (e) { e.preventDefault(); oTable.draw(); });
    $(document).on('click', ".delete", function () {
        $.post("{{ route('digital_media.tags.delete') }}", { id: $("#delete_id").val() })
            .done(function (data) { toastr[data.status](data.message); oTable.draw(); });
    });
});
</script>
@endpush
