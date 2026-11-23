{{-- Seletor de idioma: só aparece com mais de um idioma ativo (config/locales.php). Aponta para a página atual
     em cada idioma; em rotas sem nome (ou se a rota não se deixar gerar) usa o caminho atual sem prefixo. --}}
@php
    use App\Support\Locale;

    $languages = [];
    if (Locale::isMultilingual()) {
        $route = request()->route();
        $name = $route?->getName();
        $params = $route ? \Illuminate\Support\Arr::except($route->parameters(), ['locale']) : [];
        $enabled = Locale::enabled();
        $path = '/'.ltrim(request()->path(), '/');
        $basePath = preg_replace('#^/('.implode('|', array_map('preg_quote', $enabled)).')(?=/|$)#', '', $path) ?: '/';

        foreach ($enabled as $code) {
            try {
                $url = $name ? localized_route($name, $params, $code) : locale_url($basePath, $code);
            } catch (\Throwable) {
                $url = locale_url($basePath, $code);
            }
            $languages[] = [
                'code' => $code,
                'url' => $url,
                'name' => config("locales.available.$code.native_name", strtoupper($code)),
                'current' => $code === Locale::current(),
            ];
        }
    }
@endphp
@if($languages)
<nav {{ $attributes->class('iz-language-switcher') }} aria-label="{{ __('site.language.label') }}">
    <ul>
        @foreach($languages as $lang)
        <li><a href="{{ $lang['url'] }}" hreflang="{{ $lang['code'] }}" lang="{{ $lang['code'] }}" @if($lang['current']) aria-current="true" @endif><span aria-hidden="true">{{ strtoupper($lang['code']) }}</span><span class="iz-visually-hidden">{{ $lang['name'] }}</span></a></li>
        @endforeach
    </ul>
</nav>
@endif
