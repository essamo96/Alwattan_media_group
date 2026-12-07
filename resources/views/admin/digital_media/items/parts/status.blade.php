@php
    $map = [
        'draft' => ['label' => 'مسودة', 'class' => 'badge-light-secondary'],
        'processing' => ['label' => 'قيد المعالجة', 'class' => 'badge-light-warning'],
        'published' => ['label' => 'منشور', 'class' => 'badge-light-success'],
        'failed' => ['label' => 'فشل', 'class' => 'badge-light-danger'],
    ];
    $meta = $map[$status] ?? ['label' => $status, 'class' => 'badge-light-dark'];
    $error = ($status === 'failed' && !empty($error ?? null)) ? $error : null;
@endphp
@if(!empty($awaiting))
<span class="badge badge-light-info">بانتظار رفع الملف</span>
@else
<span class="badge {{ $meta['class'] }}" @if($error) title="{{ $error }}" @endif>{{ $meta['label'] }}</span>
@endif
@if($error)
    <div class="text-danger fs-8 mt-1 mw-250px text-wrap">{{ \Illuminate\Support\Str::limit($error, 140) }}</div>
@endif
