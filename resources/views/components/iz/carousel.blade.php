@props(['label' => null])
{{-- Carrossel com scroll-snap: sem JS desliza com o dedo/rato; com JS (izzy.js) ganha setas e estado.
     O elemento com [data-carousel-track] é a faixa; o nº de itens visíveis vem de --iz-per-view (CSS). --}}
<div {{ $attributes->class('iz-carousel') }} data-carousel role="group" @if($label) aria-label="{{ $label }}" @endif>
    {{ $slot }}
    <div class="iz-carousel__nav" hidden>
        <button type="button" class="iz-icon-btn" data-carousel-prev aria-label="{{ __('site.carousel.prev') }}"><x-iz.icon name="arrow-left" size="20" /></button>
        <button type="button" class="iz-icon-btn" data-carousel-next aria-label="{{ __('site.carousel.next') }}"><x-iz.icon name="arrow-right" size="20" /></button>
    </div>
</div>
@once
<script src="{{ asset('js/izzy-carousel.js') }}?v={{ @filemtime(public_path('js/izzy-carousel.js')) }}" defer></script>
@endonce
