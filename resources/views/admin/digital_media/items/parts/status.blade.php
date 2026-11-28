@php
    $map = [
        'draft' => ['label' => 'مسودة', 'class' => 'badge-light-secondary'],
        'processing' => ['label' => 'قيد المعالجة', 'class' => 'badge-light-warning'],
        'published' => ['label' => 'منشور', 'class' => 'badge-light-success'],
        'failed' => ['label' => 'فشل', 'class' => 'badge-light-danger'],
    ];
    $meta = $map[$status] ?? ['label' => $status, 'class' => 'badge-light-dark'];
@endphp
<span class="badge {{ $meta['class'] }}">{{ $meta['label'] }}</span>
