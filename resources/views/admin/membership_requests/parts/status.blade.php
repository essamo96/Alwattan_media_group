@php
$map = [
    'pending' => ['label' => 'قيد المراجعة', 'class' => 'badge-light-warning'],
    'approved' => ['label' => 'مقبول', 'class' => 'badge-light-success'],
    'rejected' => ['label' => 'مرفوض', 'class' => 'badge-light-danger'],
];
$m = $map[$status] ?? ['label' => $status, 'class' => 'badge-light-dark'];
@endphp
<span class="badge {{ $m['class'] }}">{{ $m['label'] }}</span>
