<div class="d-flex flex-column gap-2" style="min-width: 108px;">
    <div>
        <div class="fs-8 text-muted mb-1">الظهور</div>
        @if($canOrder)
            <input type="number" min="0" max="9999" class="form-control form-control-sm media-order-input" style="width:88px"
                   data-id="{{ $id }}" data-field="sort_order" value="{{ $sort }}">
        @else
            <span class="fw-bold">{{ $sort }}</span>
        @endif
    </div>
    @if($heroReady)
        <div>
            <div class="fs-8 text-muted mb-1">السلايدر</div>
            @if($canOrder)
                <input type="number" min="0" max="9999" class="form-control form-control-sm media-order-input" style="width:88px"
                       data-id="{{ $id }}" data-field="hero_sort_order" value="{{ $hero }}">
            @else
                <span class="fw-bold">{{ $hero }}</span>
            @endif
            @unless($inHero)
                <div class="fs-8 text-muted mt-1">غير مضاف للسلايدر</div>
            @endunless
        </div>
    @endif
</div>
