@props(['type' => 'origins'])
{{-- Ligações para as páginas de aterragem de SEO (App\Support\Landings). Não mostra nada com a flag
     SEO_LANDINGS_ENABLED desligada. type: "origins" (países de origem) ou "brands" (marcas indexáveis). --}}
@php
    $landings = app(App\Support\Landings::class);
    $items = $type === 'brands' ? $landings->brandLinks() : $landings->originLinks();
@endphp
@if($items)
<x-iz.related-links {{ $attributes->class('iz-related--landings') }} :items="$items" :title="__($type === 'brands' ? 'landings.links.brands_title' : 'landings.links.origins_title')" />
@endif
