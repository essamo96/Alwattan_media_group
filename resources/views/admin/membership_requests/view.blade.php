@extends('layouts.admin')

@section('title', 'طلبات العضوية')

@section('page-title')
طلبات العضوية
@endsection

@section('breadcrumbs')
<li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.view') }}" class="text-muted text-hover-primary">الرئيسية</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-muted">طلبات العضوية</li>
@endsection

@section('content')
@if(session('member_access'))
<div class="alert alert-success d-flex flex-column mb-5">
    <div class="fw-bold mb-2">بيانات الدخول الدائمة</div>
    <div>اسم المستخدم: <bdi class="fw-bold">{{ session('member_access.username') }}</bdi></div>
    <div>كلمة المرور: <bdi class="fw-bold">{{ session('member_access.password') }}</bdi></div>
    <div class="mt-2">{{ session('member_access.mailed') ? 'أُرسلت إلى بريد العضو.' : 'لم يُرسل البريد: ' . (session('member_access.mail_error') ?: 'تحقق من إعدادات البريد.') }}</div>
</div>
@endif

<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title d-flex flex-wrap gap-3">
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5"><span class="path1"></span><span class="path2"></span></i>
                <input type="text" name="q" class="form-control form-control-solid w-250px ps-12 filter-field" placeholder="بحث بالاسم أو البريد أو اسم المستخدم">
            </div>
            <select name="status" class="form-select form-select-solid w-175px filter-field">
                <option value="">كل الحالات</option>
                <option value="pending">قيد المراجعة</option>
                <option value="approved">مقبول</option>
                <option value="rejected">مرفوض</option>
            </select>
        </div>
    </div>
    <div class="card-body pt-0">
        @include('admin.layout.error')
        <table class="table align-middle table-row-dashed table-hover fs-6 gy-5" id="members_table">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th>#</th>
                    <th>الاسم</th>
                    <th>البريد</th>
                    <th>الجوال</th>
                    <th>اسم المستخدم</th>
                    <th>الحالة</th>
                    <th class="text-end">أدوات</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600"></tbody>
        </table>
    </div>
</div>
@endsection

@section('modals')
@include('layouts.partials.confirm-modal')

<div class="modal fade" id="credentials_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">بيانات الدخول الدائمة</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">اسم المستخدم: <bdi id="cred_user" class="fw-bold"></bdi></p>
                <p class="mb-2">كلمة المرور: <bdi id="cred_pass" class="fw-bold"></bdi></p>
                <p class="text-muted mb-0" id="cred_mail"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="reject_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">رفض طلب العضوية</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="reject_id">
                <label class="form-label" for="reject_reason">سبب الرفض (يصل للعضو بالبريد)</label>
                <textarea id="reject_reason" class="form-control" rows="3" maxlength="1000"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-danger" id="reject_confirm">رفض</button>
            </div>
        </div>
    </div>
</div>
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

    var oTable = $('#members_table').DataTable({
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
            url: "{{ route('membership_requests.list') }}",
            data: function (d) {
                d.q = $('input[name="q"]').val();
                d.status = $('select[name="status"]').val();
            }
        },
        order: [],
        columnDefs: [{ targets: "_all", defaultContent: "" }],
        columns: [
            { data: "", orderable: false, searchable: false },
            { data: "name" },
            { data: "email" },
            { data: "phone", orderable: false },
            { data: "username" },
            { data: "status", orderable: false },
            { data: "actions", orderable: false, searchable: false }
        ],
        drawCallback: function () {
            oTable.column(0).nodes().each(function (cell, i) {
                cell.innerHTML = (parseInt(oTable.page.info().start)) + i + 1;
            });
            if (window.KTMenu) { KTMenu.createInstances(); }
        }
    });

    var searchTimer = null;
    $('.filter-field').on('input change', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { oTable.draw(); }, 250);
    });

    function showAccess(data) {
        if (window.toastr && data.message) toastr[data.status || 'success'](data.message);
        if (data.password) {
            $('#cred_user').text(data.username || '');
            $('#cred_pass').text(data.password);
            $('#cred_mail').text(data.mailed ? 'أُرسلت البيانات إلى بريد العضو.' : ('لم يُرسل البريد: ' + (data.mail_error || 'تحقق من إعدادات البريد.')));
            bootstrap.Modal.getOrCreateInstance(document.getElementById('credentials_modal')).show();
        }
        oTable.draw(false);
    }

    $(document).on('click', '.delete', function () {
        $.post("{{ route('membership_requests.delete') }}", { id: $("#delete_id").val() })
            .done(function (data) {
                if (window.toastr) toastr[data.status](data.message);
                oTable.draw(false);
            });
    });

    $(document).on('click', '.member-approve', function (e) {
        e.preventDefault();
        $.post("{{ route('membership_requests.approve') }}", { id: $(this).data('id') })
            .done(showAccess)
            .fail(function () { if (window.toastr) toastr.error('تعذّرت الموافقة'); });
    });

    $(document).on('click', '.member-credentials', function (e) {
        e.preventDefault();
        if (!window.confirm('ستُستبدل كلمة المرور الحالية بكلمة دائمة جديدة وتُرسل للعضو. متابعة؟')) return;
        $.post("{{ route('membership_requests.credentials') }}", { id: $(this).data('id') })
            .done(showAccess)
            .fail(function () { if (window.toastr) toastr.error('تعذّر إرسال بيانات الدخول'); });
    });

    $(document).on('click', '.member-reject', function (e) {
        e.preventDefault();
        $('#reject_id').val($(this).data('id'));
        $('#reject_reason').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('reject_modal')).show();
    });

    $('#reject_confirm').on('click', function () {
        $.post("{{ route('membership_requests.reject') }}", {
            id: $('#reject_id').val(),
            reason: $('#reject_reason').val()
        }).done(function (data) {
            bootstrap.Modal.getInstance(document.getElementById('reject_modal')).hide();
            if (window.toastr) toastr[data.status](data.message);
            if (data.status === 'success') oTable.draw(false);
        }).fail(function () {
            if (window.toastr) toastr.error('تعذّر رفض الطلب');
        });
    });
});
</script>
@endpush
