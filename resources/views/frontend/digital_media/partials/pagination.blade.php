{{-- ترقيم صفحات الإعلام الرقمي — متوافق مع RTL/LTR ومع هوية الصفحة (digital-media.css) --}}
@if ($paginator->hasPages())
    @php
        $prevLabel = trim(str_replace(['&laquo;', '&raquo;', '«', '»'], '', __('pagination.previous')));
        $nextLabel = trim(str_replace(['&laquo;', '&raquo;', '«', '»'], '', __('pagination.next')));
    @endphp
    <nav class="dm-pager" role="navigation" aria-label="{{ app()->getLocale() === 'ar' ? 'التنقل بين الصفحات' : 'Pagination' }}">
        <ul class="dm-pager__list">
            {{-- السابق --}}
            <li class="dm-pager__item dm-pager__item--edge">
                @if ($paginator->onFirstPage())
                    <span class="dm-pager__link dm-pager__link--edge is-disabled" aria-disabled="true">
                        <svg class="dm-pager__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="dm-pager__label">{{ $prevLabel }}</span>
                    </span>
                @else
                    <a class="dm-pager__link dm-pager__link--edge" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                        <svg class="dm-pager__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="dm-pager__label">{{ $prevLabel }}</span>
                    </a>
                @endif
            </li>

            {{-- أرقام الصفحات --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="dm-pager__item" aria-hidden="true"><span class="dm-pager__dots">&hellip;</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="dm-pager__item">
                            @if ($page == $paginator->currentPage())
                                <span class="dm-pager__link is-active" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="dm-pager__link" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- التالي --}}
            <li class="dm-pager__item dm-pager__item--edge">
                @if ($paginator->hasMorePages())
                    <a class="dm-pager__link dm-pager__link--edge" href="{{ $paginator->nextPageUrl() }}" rel="next">
                        <span class="dm-pager__label">{{ $nextLabel }}</span>
                        <svg class="dm-pager__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                @else
                    <span class="dm-pager__link dm-pager__link--edge is-disabled" aria-disabled="true">
                        <span class="dm-pager__label">{{ $nextLabel }}</span>
                        <svg class="dm-pager__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                @endif
            </li>
        </ul>
        <p class="dm-pager__meta">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} / {{ $paginator->total() }}
        </p>
    </nav>
@endif
