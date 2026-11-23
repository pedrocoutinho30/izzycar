@props(['number', 'message' => null, 'label' => null])
@php
    $digits = preg_replace('/\D+/', '', (string) $number);
    $url = 'https://wa.me/'.$digits.($message ? '?text='.rawurlencode($message) : '');
@endphp
@if($digits !== '')
<a href="{{ $url }}" {{ $attributes->class('iz-fab') }} target="_blank" rel="noopener" aria-label="{{ $label ?? __('site.whatsapp.label') }}"><x-iz.icon name="whatsapp" size="28" /></a>
@endif
