@props(['tone' => 'default', 'id' => null, 'width' => 'default'])
@php
    $tone = in_array($tone, ['default', 'soft', 'dark'], true) ? $tone : 'default';
    $container = $width === 'narrow' ? 'iz-container iz-container--narrow' : 'iz-container';
@endphp
<section @if($id) id="{{ $id }}" @endif {{ $attributes->class(['iz-section', 'iz-section--'.$tone => $tone !== 'default']) }}>
    <div class="{{ $container }}">{{ $slot }}</div>
</section>
