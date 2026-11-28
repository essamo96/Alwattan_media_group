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
            <select name="status" class="form-select form-select-solid w-200px searchable-select">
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
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="purchases_table">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th>#</th><th>العضو</th><th>المحتوى</th><th>الحالة</th><th>تحديث</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600"></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<link href="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" />
<script src="{{ asset_v('assets/metronic/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script>
$(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
    var oTable = $('#purchases_table').DataTable({
        processing: true, serverSide: true, pageLength: 25,
        language: { processing: "جاري التحميل...", zeroRecords: "لا توجد بيانات", paginate: { previous: "السابق", next: "التالي" } },
        ajax: { url: "{{ route('media_purchase_requests.list') }}", data: function (d) { d.status = $('select[name="status"]').val(); }},
        columnDefs: [{ targets: '_all', defaultContent: '' }],
        columns: [
            { data: null, orderable: false, searchable: false, defaultContent: '' }, { data: "member" }, { data: "media" },
            { data: "status" }, { data: "actions", orderable: false }
        ],
        drawCallback: function () {
            oTable.column(0).nodes().each(function (cell, i) { cell.innerHTML = oTable.page.info().start + i + 1; });
        }
    });
    $('.searchable-select').on('change', function () { oTable.draw(); });
    $(document).on('change', '.purchase-status', function () {
        var el = $(this);
        $.post("{{ route('media_purchase_requests.status') }}", { id: el.data('id'), status: el.val() })
            .done(function (data) {
                toastr[data.status](data.message);
                oTable.draw();
                if (data.open_count !== undefined) $('#sidebar_purchase_badge').text(data.open_count);
            });
    });
});
</script>
@endpush
