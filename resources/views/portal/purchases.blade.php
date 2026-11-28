@extends('layouts.user_portal')

@section('title', __('طلبات الشراء'))
@section('page-title', __('طلبات الشراء'))
@php($active_menu = 'purchases')

@section('content')
@php
$statusMap = [
    'new' => ['ar' => 'جديد', 'class' => 'badge-light-primary'],
    'in_review' => ['ar' => 'قيد المراجعة', 'class' => 'badge-light-warning'],
    'approved' => ['ar' => 'مقبول', 'class' => 'badge-light-success'],
    'rejected' => ['ar' => 'مرفوض', 'class' => 'badge-light-danger'],
];
@endphp
<div class="card">
    <div class="card-body">
        <table class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-gray-400 fw-bold fs-7 text-uppercase">
                    <th>{{ __('المحتوى') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('ملاحظة الإدارة') }}</th>
                    <th>{{ __('التاريخ') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $p)
                    @php($m = $statusMap[$p->status] ?? ['ar' => $p->status, 'class' => 'badge-light'])
                    <tr>
                        <td>{{ optional($p->mediaItem)->title_ar }}</td>
                        <td><span class="badge {{ $m['class'] }}">{{ $m['ar'] }}</span></td>
                        <td>{{ $p->admin_note ?: '—' }}</td>
                        <td>{{ $p->created_at->format('Y-m-d') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-10">{{ __('لا توجد طلبات شراء') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $purchases->links() }}
    </div>
</div>
@endsection
