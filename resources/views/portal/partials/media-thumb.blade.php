@php
    $ptThumbSrc = optional($item)->thumbnail;
    $ptThumbUrl = $ptThumbSrc
        ? (\Illuminate\Support\Str::startsWith($ptThumbSrc, ['http://', 'https://']) ? $ptThumbSrc : url(ltrim($ptThumbSrc, '/')))
        : asset('assets/front/images/misc/1.jpg');
@endphp
<img src="{{ $ptThumbUrl }}" alt="" class="pt-thumb" loading="lazy">
