@extends('layouts.user_portal')

@section('title', __('المفضلة'))
@section('page-title', __('المفضلة'))
@php($active_menu = 'favorites')

@section('content')
    @include('portal.partials.media-grid', ['rows' => $favorites, 'empty' => __('لم تضف أي محتوى إلى المفضلة بعد'), 'emptyIcon' => 'ki-heart'])
@endsection
