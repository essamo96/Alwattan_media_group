@extends('layouts.admin')

@section('title', 'طلبات شراء المحتوى')

@section('page-title')
طلبات شراء المحتوى
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">طلبات شراء المحتوى</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <select name="status" class="form-select form-select-solid w-200px filter-field">
                <option value="">كل الحالات</option>
                <option value="new">جديد</option>
                <option value="in_review">قيد المراجعة</option>
                <option value="approved">مقبول</option>
                <option value="rejected">مرفوض</option>
            </select>
        </div>
    </div>
    <div class="card-body pt-0">
        @include('admin.layout.error')
        <table class="table align-middle table-row-dashed table-hover fs-6 gy-5" id="purchase_requests_table">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th>#</th>
                    <th>العضو</th>
                    <th>البريد</th>
                    <th>المحتوى</th>
                    <th>ملاحظة العضو</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                    <th class="text-end">الإجراء</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600"></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<link href="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
<script src="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    var oTable = $('#purchase_requests_table').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        searching: false,
        language: {
            processing: "جاري التحميل...",
            lengthMenu: "إظهار _MENU_ عنصر",
            zeroRecords: "لا توجد طلبات",
            info: "عرض _START_ إلى _END_ من أصل _TOTAL_ عنصر",
            infoEmpty: "لا توجد بيانات",
            infoFiltered: "(منتقاة من أصل _MAX_ عنصر)",
            paginate: { first: "الأول", previous: "السابق", next: "التالي", last: "الأخير" }
        },
        pageLength: 25,
        ajax: {
            url: "{{ route('media_purchase_requests.list') }}",
            data: function (d) {
                d.status = $('select[name="status"]').val();
            }
        },
        order: [],
        columnDefs: [{ targets: "_all", defaultContent: "" }],
        columns: [
            { data: "", orderable: false, searchable: false },
            { data: "member", orderable: false },
            { data: "email", orderable: false },
            { data: "media", orderable: false },
            { data: "member_note", orderable: false },
            { data: "status", orderable: false },
            { data: "created_at", name: "created_at" },
            { data: "actions", orderable: false, searchable: false }
        ],
        drawCallback: function () {
            oTable.column(0).nodes().each(function (cell, i) {
                cell.innerHTML = (parseInt(oTable.page.info().start)) + i + 1;
            });
        }
    });

    $('.filter-field').on('change', function () { oTable.draw(); });

    $(document).on('change', '.purchase-status', function () {
        var $el = $(this);
        $.post("{{ route('media_purchase_requests.status') }}", {
            id: $el.data('id'),
            status: $el.val()
        }).done(function (data) {
            if (window.toastr) toastr[data.status](data.message);
            if (data.status === 'success') oTable.draw(false);
        }).fail(function () {
            if (window.toastr) toastr.error('تعذّر تحديث الحالة');
        });
    });
});
</script>
@endpush
