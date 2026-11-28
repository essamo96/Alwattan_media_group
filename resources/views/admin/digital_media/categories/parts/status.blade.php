@if($status == 0)
<a data-href="{{ Crypt::encrypt($id) }}" class="badge badge-light-danger @can('admin.digital_media_categories.status') status cursor-pointer @endcan">
    <i class="ki-duotone ki-cross fs-6 me-1"></i> غير فعال
</a>
@else
<a data-href="{{ Crypt::encrypt($id) }}" class="badge badge-light-success @can('admin.digital_media_categories.status') status cursor-pointer @endcan">
    <i class="ki-duotone ki-check fs-6 me-1"></i> فعال
</a>
@endif
