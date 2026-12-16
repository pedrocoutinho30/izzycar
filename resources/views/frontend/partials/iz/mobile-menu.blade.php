{{-- Menu móvel em ecrã inteiro. Filho direto do <body>: com JS, o izzy.js abre-o, foca o botão de fechar,
     torna o resto da página inert e fecha com Esc. Sem JS, abre com :target (#iz-menu) e fecha com o link "#". --}}
@php
    $navItems = App\Services\ImportDealPricing::navItems(trans('nav.items'), trans('nav.deals'));
    $cta = trans('nav.cta');
    $menuPhone = $iz_phone ?? '';
    $menuEmail = $iz_email ?? '';
@endphp
<div id="iz-menu" class="iz-menu" role="dialog" aria-modal="true" aria-label="{{ __('nav.menu') }}">
    <div class="iz-menu__bar">
        <span class="iz-brand" aria-hidden="true">@include('frontend.partials.iz.logo')</span>
        <a href="#" class="iz-icon-btn" data-menu-close aria-label="{{ __('site.a11y.menu_close') }}"><x-iz.icon name="close" /></a>
    </div>

    <nav class="iz-menu__nav" aria-label="{{ __('nav.label') }}">
        <ul class="iz-menu__list">
            @foreach($navItems as $item)
            @if(! empty($item['children']))
            <li>
                <span class="iz-menu__link iz-menu__group">{{ $item['label'] }}</span>
                <ul class="iz-menu__sub">
                    @foreach($item['children'] as $child)
                    <li><a href="{{ localized_route($child['route']) }}" class="iz-menu__link iz-menu__link--sub" @if(request()->routeIs($child['active'] ?? $child['route'])) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                    @endforeach
                </ul>
            </li>
            @else
            <li><a href="{{ localized_route($item['route']) }}" class="iz-menu__link" @if(request()->routeIs($item['active'] ?? $item['route'])) aria-current="page" @endif>{{ $item['label'] }}</a></li>
            @endif
            @endforeach
        </ul>
    </nav>

    <div class="iz-menu__foot">
        <a href="{{ localized_route($cta['route']) }}" class="iz-btn iz-btn--primary iz-menu__cta">{{ $cta['label'] }}</a>
        @if($menuPhone || $menuEmail)
        <ul class="iz-menu__contacts">
            @if($menuPhone)
            <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $menuPhone) }}"><x-iz.icon name="phone" size="20" />{{ $menuPhone }}</a></li>
            @endif
            @if($menuEmail)
            <li><a href="mailto:{{ $menuEmail }}"><x-iz.icon name="mail" size="20" />{{ $menuEmail }}</a></li>
            @endif
        </ul>
        @endif
        <x-iz.language-switcher />
    </div>
</div>
