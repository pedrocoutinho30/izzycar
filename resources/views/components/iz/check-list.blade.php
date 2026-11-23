@props(['items' => []])
{{-- Lista curta com marca de verificação (p. ex. "para quem é" / "o que inclui" das páginas de serviço).
     Itens escapados; passar HtmlString para HTML confiável. --}}
<ul {{ $attributes->class('iz-check-list') }}>
    @foreach($items as $item)
    <li class="iz-check-list__item"><x-iz.icon name="check" size="20" class="iz-check-list__icon" /><span>{{ $item }}</span></li>
    @endforeach
</ul>
