@props(['href' => null, 'variant' => 'primary', 'type' => 'button', 'icon' => null])
@php
    $variant = in_array($variant, ['primary', 'secondary', 'ghost'], true) ? $variant : 'primary';
    $classes = 'iz-btn iz-btn--'.$variant;
@endphp
@if($href)
<a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}@if($icon)<x-iz.icon :name="$icon" size="20" />@endif</a>
@else
<button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}@if($icon)<x-iz.icon :name="$icon" size="20" />@endif</button>
@endif
