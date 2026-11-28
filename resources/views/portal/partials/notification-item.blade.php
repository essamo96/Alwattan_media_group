@php
    $nData = $n->data ?? [];
    $nAr = app()->getLocale() === 'ar';
    $nMeta = \App\Notifications\PortalDatabaseNotification::meta($nData['type'] ?? null);
    $nTitle = $nAr ? ($nData['title_ar'] ?? '') : ($nData['title_en'] ?? ($nData['title_ar'] ?? ''));
    $nMsg = $nAr ? ($nData['message_ar'] ?? '') : ($nData['message_en'] ?? ($nData['message_ar'] ?? ''));
    $nCompact = $compact ?? false;
@endphp
<a href="{{ route('portal.notifications.open', $n->id) }}" class="pn-item{{ $n->read_at ? '' : ' is-unread' }}{{ $nCompact ? ' pn-item--compact' : '' }}">
    <span class="pn-item__icon bg-light-{{ $nMeta['color'] }}">
        <i class="ki-duotone {{ $nMeta['icon'] }} fs-2 text-{{ $nMeta['color'] }}"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>
    </span>
    <span class="pn-item__body">
        <span class="pn-item__title">{{ $nTitle }}</span>
        @if($nMsg)
            <span class="pn-item__msg">{{ $nMsg }}</span>
        @endif
        <span class="pn-item__time">{{ optional($n->created_at)->diffForHumans() }}</span>
    </span>
    <span class="pn-item__dot" aria-hidden="true"></span>
</a>
