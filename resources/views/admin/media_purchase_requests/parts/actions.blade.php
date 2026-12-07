@can('admin.media_purchase_requests.manage')
<div class="d-flex">
    <select class="form-select form-select-sm purchase-status" data-id="{{ Crypt::encrypt($id) }}" style="min-width:150px">
        @foreach(['new' => 'جديد', 'in_review' => 'قيد المراجعة', 'approved' => 'مقبول', 'rejected' => 'مرفوض'] as $value => $label)
            <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>
@endcan
