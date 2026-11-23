@props(['eyebrow' => null, 'title', 'subtitle' => null, 'as' => 'h2', 'align' => 'start'])
@php $tag = in_array($as, ['h1', 'h2', 'h3'], true) ? $as : 'h2'; @endphp
<header {{ $attributes->class(['iz-heading', 'iz-heading--center' => $align === 'center']) }}>
    @if($eyebrow)<p class="iz-eyebrow">{{ $eyebrow }}</p>@endif
    <{{ $tag }} class="iz-heading__title iz-{{ $tag }}">{{ $title }}</{{ $tag }}>
    @if($subtitle)<p class="iz-heading__subtitle">{{ $subtitle }}</p>@endif
</header>
