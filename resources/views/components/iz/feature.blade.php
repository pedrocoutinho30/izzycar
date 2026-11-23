@props(['icon' => null, 'title', 'text' => null, 'as' => 'h3'])
<div {{ $attributes->class('iz-feature') }}>
    @if($icon)<x-iz.icon :name="$icon" size="28" class="iz-feature__icon" />@endif
    <{{ $as }} class="iz-feature__title">{{ $title }}</{{ $as }}>
    @if($text)<p class="iz-feature__text">{{ $text }}</p>@endif
    {{ $slot }}
</div>
