<div class="d-flex flex-column align-items-start gap-1">
@if($url)
    <a href="{{ $edit }}" title="تعديل">
        <img src="{{ $url }}" alt="" class="rounded border" style="width:88px;height:56px;object-fit:cover;">
    </a>
@else
    <a href="{{ $edit }}" class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-muted fs-8 text-center px-1" style="width:88px;height:56px;" title="تعديل">
        بدون غلاف
    </a>
@endif
    <button type="button" class="btn btn-sm btn-light-primary py-1 px-2 media-preview" data-preview-url="{{ $preview }}">معاينة</button>
</div>
