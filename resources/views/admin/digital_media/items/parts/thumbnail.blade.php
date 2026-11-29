@if($url)
    <a href="{{ $edit }}" title="تعديل">
        <img src="{{ $url }}" alt="" class="rounded border" style="width:88px;height:56px;object-fit:cover;">
    </a>
@else
    <a href="{{ $edit }}" class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-muted fs-8 text-center px-1" style="width:88px;height:56px;" title="تعديل">
        بدون غلاف
    </a>
@endif
