{{-- Keep in sync with feedItemHtml() in public/assets/js/admin-notifications.js --}}
<a href="{{ $a['url'] }}" class="ma-item{{ $a['unread'] ? ' is-unread' : '' }}" data-ma-id="{{ $a['id'] }}" data-ma-group="{{ $a['group'] }}">
    <span class="ma-item__icon bg-light-{{ $a['color'] }}">
        <i class="ki-duotone {{ $a['icon'] }} fs-2 text-{{ $a['color'] }}"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
    </span>
    <span class="ma-item__body">
        <span class="ma-item__line"><b>{{ $a['member_name'] }}</b> {{ $a['label'] }} <b>{{ $a['media_title'] }}</b></span>
        @if(!empty($a['excerpt']))
            <span class="ma-item__excerpt">{{ $a['excerpt'] }}</span>
        @endif
        <span class="ma-item__time">{{ $a['time'] }}</span>
    </span>
    <span class="ma-item__dot" aria-hidden="true"></span>
</a>
