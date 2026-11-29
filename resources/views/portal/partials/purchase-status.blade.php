@php
    $ptStatusLabels = [
        'new' => __('جديد'),
        'in_review' => __('قيد المراجعة'),
        'approved' => __('مقبول'),
        'rejected' => __('مرفوض'),
    ];
@endphp
<span class="pt-status pt-status--{{ $status }}">{{ $ptStatusLabels[$status] ?? $status }}</span>
