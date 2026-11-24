@extends('layouts.iz')

{{-- Página de erro 404 no design novo (chrome "bare", noindex). Ver errors/_iz-pagina. --}}
@section('chrome', 'bare')
@section('title', __('errors.not_found.title').' | '.__('seo.site_name'))
@section('meta_description', __('errors.not_found.text'))
@section('robots', 'noindex')

@section('content')
@include('errors._iz-pagina', ['code' => '404', 'title' => __('errors.not_found.title'), 'text' => __('errors.not_found.text'), 'links' => true])
@endsection
