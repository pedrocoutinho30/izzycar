@props(['items' => null, 'title' => null, 'current' => null])
{{-- Ligações relacionadas entre páginas de serviço: <nav> com lista de ligações de texto descritivo.
     `items`: [['href' => …, 'label' => …], …]. Sem `items`, usa o conjunto padrão (importação, legalização, simulador,
     viaturas, consignação; nunca retomas nem venda) sem a página indicada em `current`. Os textos vêm de lang/pt/links.php. --}}
@php
    if ($items === null) {
        $routes = ['import' => 'frontend.import', 'legalization' => 'frontend.legalization', 'simulator' => 'frontend.cost-simulator', 'vehicles' => 'vehicles.list', 'consignment' => 'frontend.consignment'];
        $items = collect($routes)->except((string) $current)->map(fn ($route, $key) => ['href' => route($route), 'label' => __("links.items.$key")])->values()->all();
    }
    $title = $title ?? __('links.title');
@endphp
@if(count($items))
<x-iz.section {{ $attributes->class('iz-related') }}>
    <h2 class="iz-h3 iz-related__title">{{ $title }}</h2>
    <nav class="iz-related__nav" aria-label="{{ $title }}">
        <ul class="iz-related__list">
            @foreach($items as $item)
            <li><a class="iz-related__link" href="{{ $item['href'] }}">{{ $item['label'] }}</a></li>
            @endforeach
        </ul>
    </nav>
</x-iz.section>
@endif
