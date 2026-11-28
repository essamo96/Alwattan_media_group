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
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title flex-wrap gap-3">
            <input type="text" name="name" class="form-control form-control-solid w-200px searchable" placeholder="بحث">
            <select name="status" class="form-select form-select-solid w-150px searchable-select">
                <option value="">كل الحالات</option>
                <option value="pending" selected>قيد المراجعة</option>
                <option value="approved">مقبول</option>
                <option value="rejected">مرفوض</option>
            </select>
        </div>
    </div>
    <div class="card-body pt-0">
        @include('admin.layout.error')
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="membership_table">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th>#</th><th>الاسم</th><th>البريد</th><th>الهاتف</th><th>الحالة</th><th>الأوامر</th>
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

    function updateBadge(count) {
        if (count === undefined) return;
        var $badge = $('#sidebar_membership_badge');
        $badge.text(count);
        if (count > 0) $badge.removeClass('d-none');
        else $badge.addClass('d-none');
    }

    function showStatus(filter) {
        $('select[name="status"]').val(filter);
        oTable.draw();
    }

    var oTable = $('#membership_table').DataTable({
        processing: true, serverSide: true, pageLength: 25,
        language: {
            processing: "جاري التحميل...",
            zeroRecords: "لا توجد بيانات",
            paginate: { previous: "السابق", next: "التالي" }
        },
        ajax: {
            url: "{{ route('membership_requests.list') }}",
            data: function (d) {
                d.name = $('input[name="name"]').val();
                d.status = $('select[name="status"]').val();
            }
        },
        columnDefs: [{ targets: '_all', defaultContent: '' }],
        columns: [
            { data: null, orderable: false, searchable: false, defaultContent: '' },
            { data: "name" }, { data: "email" }, { data: "phone" },
            { data: "membership_status" }, { data: "actions", orderable: false }
        ],
        drawCallback: function () {
            oTable.column(0).nodes().each(function (cell, i) {
                cell.innerHTML = oTable.page.info().start + i + 1;
            });
        }
    });

    $('.searchable, .searchable-select').on('input change', function () { oTable.draw(); });

    // —— قبول: SweetAlert ——
    $(document).on('click', '.approve-member', function () {
        var id = $(this).data('id');
        var name = $(this).data('name') || '';

        Swal.fire({
            title: 'قبول طلب العضوية؟',
            html: name
                ? '<div class="text-gray-700 fs-6">سيتم قبول <strong>' + $('<div>').text(name).html() + '</strong> وإنشاء حسابه وإرسال بيانات الدخول بالبريد.</div>'
                : '<div class="text-gray-700 fs-6">سيتم إنشاء حساب للمتقدم وإرسال بيانات الدخول بالبريد الإلكتروني.</div>',
            icon: 'question',
            showCancelButton: true,
            reverseButtons: true,
            focusCancel: true,
            confirmButtonText: 'نعم، قبول',
            cancelButtonText: 'إلغاء',
            customClass: {
                confirmButton: 'btn btn-success',
                cancelButton: 'btn btn-light'
            },
            buttonsStyling: false
        }).then(function (result) {
            if (!result.isConfirmed) return;

            Swal.fire({
                title: 'جاري القبول...',
                allowOutsideClick: false,
                didOpen: function () { Swal.showLoading(); }
            });

            $.post("{{ route('membership_requests.approve') }}", { id: id })
                .done(function (data) {
                    updateBadge(data.pending_count);
                    Swal.fire({
                        icon: data.status === 'success' ? 'success' : 'error',
                        title: data.status === 'success' ? 'تم القبول' : 'تعذّر القبول',
                        text: data.message,
                        confirmButtonText: 'حسناً',
                        customClass: { confirmButton: 'btn btn-primary' },
                        buttonsStyling: false
                    });
                    if (data.status === 'success') showStatus('approved');
                    else oTable.draw();
                })
                .fail(function () {
                    Swal.fire({
                        icon: 'error',
                        title: 'خطأ',
                        text: 'حدث خطأ أثناء تنفيذ العملية',
                        confirmButtonText: 'حسناً',
                        customClass: { confirmButton: 'btn btn-primary' },
                        buttonsStyling: false
                    });
                });
        });
    });

    // —— رفض: SweetAlert (بدون حذف — تحديث الحالة فقط) ——
    $(document).on('click', '.reject-member', function () {
        var id = $(this).data('id');
        var name = $(this).data('name') || '';

        Swal.fire({
            title: 'رفض طلب العضوية',
            html: (name
                ? '<div class="mb-3 text-gray-700">رفض طلب <strong>' + $('<div>').text(name).html() + '</strong></div>'
                : '') +
                '<div class="text-muted fs-7 mb-3">لن يتم حذف المتقدم. سيبقى السجل بحالة «مرفوض» مع إشعاره بالسبب.</div>',
            icon: 'warning',
            input: 'textarea',
            inputLabel: 'سبب الرفض',
            inputPlaceholder: 'اكتب سبب الرفض بوضوح (3 أحرف على الأقل)...',
            inputAttributes: { 'aria-label': 'سبب الرفض', rows: 4 },
            showCancelButton: true,
            reverseButtons: true,
            focusCancel: true,
            confirmButtonText: 'تأكيد الرفض',
            cancelButtonText: 'إلغاء',
            customClass: {
                confirmButton: 'btn btn-danger',
                cancelButton: 'btn btn-light',
                input: 'form-control form-control-solid'
            },
            buttonsStyling: false,
            preConfirm: function (reason) {
                reason = (reason || '').trim();
                if (reason.length < 3) {
                    Swal.showValidationMessage('سبب الرفض مطلوب (3 أحرف على الأقل)');
                    return false;
                }
                if (reason.length > 1000) {
                    Swal.showValidationMessage('سبب الرفض طويل جداً');
                    return false;
                }
                return reason;
            }
        }).then(function (result) {
            if (!result.isConfirmed) return;

            Swal.fire({
                title: 'جاري الرفض...',
                allowOutsideClick: false,
                didOpen: function () { Swal.showLoading(); }
            });

            $.post("{{ route('membership_requests.reject') }}", {
                id: id,
                rejection_reason: result.value
            })
                .done(function (data) {
                    updateBadge(data.pending_count);
                    Swal.fire({
                        icon: data.status === 'success' ? 'success' : 'error',
                        title: data.status === 'success' ? 'تم الرفض' : 'تعذّر الرفض',
                        text: data.message,
                        confirmButtonText: 'حسناً',
                        customClass: { confirmButton: 'btn btn-primary' },
                        buttonsStyling: false
                    });
                    // أظهر قائمة المرفوضين ليظهر السجل بدل اختفائه من «قيد المراجعة»
                    if (data.status === 'success') showStatus('rejected');
                    else oTable.draw();
                })
                .fail(function () {
                    Swal.fire({
                        icon: 'error',
                        title: 'خطأ',
                        text: 'حدث خطأ أثناء تنفيذ العملية',
                        confirmButtonText: 'حسناً',
                        customClass: { confirmButton: 'btn btn-primary' },
                        buttonsStyling: false
                    });
                });
        });
    });
});
</script>
@endpush
