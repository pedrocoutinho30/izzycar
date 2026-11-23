@props(['title', 'text' => null, 'tone' => 'dark', 'id' => null])
<x-iz.section :tone="$tone" :id="$id" :attributes="$attributes->class('iz-cta')">
    <div class="iz-cta__inner">
        <div class="iz-cta__copy">
            <h2 class="iz-cta__title">{{ $title }}</h2>
            @if($text)<p class="iz-cta__text">{{ $text }}</p>@endif
        </div>
        <div class="iz-actions">{{ $slot }}</div>
    </div>
</x-iz.section>
