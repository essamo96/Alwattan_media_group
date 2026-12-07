<div class="d-flex">
    <a href="#" class="btn btn-sm btn-light btn-active-light-primary" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
        أدوات
        <i class="ki-duotone ki-down fs-5 ms-1"></i>
    </a>
    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-200px py-4" data-kt-menu="true">
        @canany(['admin.membership_requests.approve', 'admin.membership_requests.edit'])
        <div class="menu-item px-3">
            <a href="{{ route('membership_requests.edit', ['id' => rawurlencode(Crypt::encrypt($id))]) }}" class="menu-link px-3">تعديل البيانات</a>
        </div>
        @endcanany
        @canany(['admin.membership_requests.approve', 'admin.membership_requests.password'])
        <div class="menu-item px-3">
            <a href="{{ route('membership_requests.password', ['id' => rawurlencode(Crypt::encrypt($id))]) }}" class="menu-link px-3">تغيير كلمة المرور</a>
        </div>
        <div class="menu-item px-3">
            <a href="#" class="menu-link px-3 member-credentials" data-id="{{ Crypt::encrypt($id) }}">إرسال اسم مستخدم وكلمة مرور دائمة</a>
        </div>
        @endcanany
        @can('admin.membership_requests.approve')
        @if($status !== 'approved')
        <div class="menu-item px-3">
            <a href="#" class="menu-link px-3 member-approve" data-id="{{ Crypt::encrypt($id) }}">موافقة وإرسال بيانات الدخول</a>
        </div>
        @endif
        @endcan
        @can('admin.membership_requests.reject')
        @if($status !== 'rejected')
        <div class="menu-item px-3">
            <a href="#" class="menu-link px-3 member-reject" data-id="{{ Crypt::encrypt($id) }}">رفض الطلب</a>
        </div>
        @endif
        @endcan
        @canany(['admin.membership_requests.approve', 'admin.membership_requests.delete'])
        <div class="menu-item px-3">
            <a href="#" data-href="{{ Crypt::encrypt($id) }}" data-bs-toggle="modal" data-bs-target="#confirm" class="menu-link px-3">حذف العضو</a>
        </div>
        @endcanany
    </div>
</div>
