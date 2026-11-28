@can('admin.media_purchase_requests.manage')
<div class="d-flex">
    <select class="form-select form-select-sm purchase-status" data-id="{{ Crypt::encrypt($id) }}" style="min-width:130px">
        @foreach(['new','in_review','approved','rejected'] as $st)
            <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
        @endforeach
    </select>
</div>
@endcan
