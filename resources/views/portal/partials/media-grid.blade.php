{{-- $rows: paginator of MediaFavorite|MediaSave; $empty: message --}}
<div class="row g-5">
    @forelse($rows as $row)
        @php
            $item = $row->mediaItem;
            $thumb = $item->thumbnail
                ? (\Illuminate\Support\Str::startsWith($item->thumbnail, ['http://', 'https://']) ? $item->thumbnail : url(ltrim($item->thumbnail, '/')))
                : asset('assets/front/images/misc/1.jpg');
        @endphp
        <div class="col-sm-6 col-xl-4">
            <a href="{{ route('digital_media.public', ['media' => $item->id]) }}" class="pm-card">
                <div class="pm-card__thumb">
                    <img src="{{ $thumb }}" alt="" loading="lazy">
                    <div class="pm-card__play">
                        <span><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15a1 1 0 0 0 1.5.9l12-7.5a1 1 0 0 0 0-1.8l-12-7.5A1 1 0 0 0 7 4.5z"/></svg></span>
                    </div>
                </div>
                <div class="pm-card__body">
                    <div class="pm-card__type">{{ optional($item->category)->localizedName() }}</div>
                    <div class="pm-card__title">{{ $item->localizedTitle() }}</div>
                    <div class="pm-card__meta">{{ optional($row->created_at)->diffForHumans() }}</div>
                </div>
            </a>
        </div>
    @empty
        <div class="col-12">
            <div class="pn-empty py-15">
                <i class="ki-duotone {{ $emptyIcon ?? 'ki-bookmark' }} fs-4x text-gray-300 mb-3"><span class="path1"></span><span class="path2"></span></i>
                <span class="fs-6">{{ $empty }}</span>
                <a href="{{ route('digital_media.public') }}" class="btn btn-sm btn-primary mt-4">{{ __('تصفح الإعلام الرقمي') }}</a>
            </div>
        </div>
    @endforelse
</div>
@if($rows->hasPages())
    <div class="mt-6 d-flex justify-content-center">{{ $rows->links() }}</div>
@endif
