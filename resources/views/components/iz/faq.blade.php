@props(['items' => [], 'open' => null])
{{-- Sem JS: <details>/<summary> nativos. Respostas são escapadas; passar HtmlString para HTML confiável. --}}
<div {{ $attributes->class('iz-faq') }}>
    @foreach($items as $i => $item)
    <details class="iz-faq__item" @if($open === $i) open @endif>
        <summary class="iz-faq__q"><span>{{ $item['q'] }}</span><span class="iz-faq__mark" aria-hidden="true"></span></summary>
        <div class="iz-faq__a">{{ $item['a'] }}</div>
    </details>
    @endforeach
</div>
