@if($status === 'pending' && (auth()->user()->can('admin.membership_requests.approve') || auth()->user()->can('admin.membership_requests.reject')))
<div class="d-flex gap-2">
    @can('admin.membership_requests.approve')
    <button type="button"
            class="btn btn-sm btn-light-success approve-member"
            data-id="{{ Crypt::encrypt($id) }}"
            data-name="{{ $name ?? '' }}">
        <i class="ki-duotone ki-check fs-5"><span class="path1"></span><span class="path2"></span></i>
        قبول
    </button>
    @endcan
    @can('admin.membership_requests.reject')
    <button type="button"
            class="btn btn-sm btn-light-danger reject-member"
            data-id="{{ Crypt::encrypt($id) }}"
            data-name="{{ $name ?? '' }}">
        <i class="ki-duotone ki-cross fs-5"><span class="path1"></span><span class="path2"></span></i>
        رفض
    </button>
    @endcan
</div>
@elseif($status === 'rejected')
<span class="text-muted fs-7">مرفوض — السجل محفوظ</span>
@elseif($status === 'approved')
<span class="badge badge-light-success">عضو معتمد</span>
@else
—
@endif
