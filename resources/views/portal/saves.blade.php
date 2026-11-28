@extends('layouts.user_portal')

@section('title', __('المحفوظات'))
@section('page-title', __('المحفوظات'))
@php($active_menu = 'saves')

@section('content')
    @include('portal.partials.media-grid', ['rows' => $saves, 'empty' => __('لا توجد عناصر محفوظة بعد'), 'emptyIcon' => 'ki-bookmark'])
@endsection
