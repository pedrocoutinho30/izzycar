@props(['items' => []])
<nav {{ $attributes->class('iz-breadcrumb') }} aria-label="{{ __('site.a11y.breadcrumb') }}">
    <ol>
        @foreach($items as $item)
        <li>
            @if(!$loop->last && !empty($item['url']))
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @else
            <span @if($loop->last) aria-current="page" @endif>{{ $item['label'] }}</span>
            @endif
        </li>
        @endforeach
    </ol>
</nav>
