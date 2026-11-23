@props(['n', 'title', 'text' => null, 'as' => 'h3'])
<li {{ $attributes->class('iz-step') }}>
    <span class="iz-step__n" aria-hidden="true">{{ str_pad((string) $n, 2, '0', STR_PAD_LEFT) }}</span>
    <{{ $as }} class="iz-step__title">{{ $title }}</{{ $as }}>
    @if($text)<p class="iz-step__text">{{ $text }}</p>@endif
    {{ $slot }}
</li>
