@props(['href'])
<a href="{{ $href }}" {{ $attributes->class('iz-link-arrow') }}><span>{{ $slot }}</span><x-iz.icon name="arrow-right" size="20" /></a>
