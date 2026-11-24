@extends('layouts.iz')

{{-- Página de erro 429 no design novo (chrome "bare", noindex). Ver errors/_iz-pagina. --}}
@section('chrome', 'bare')
@section('title', __('errors.too_many.title').' | '.__('seo.site_name'))
@section('meta_description', __('errors.too_many.text'))
@section('robots', 'noindex')

@section('content')
@include('errors._iz-pagina', ['code' => '429', 'title' => __('errors.too_many.title'), 'text' => __('errors.too_many.text'), 'links' => false])
@endsection
