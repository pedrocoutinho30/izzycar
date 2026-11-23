{{-- Header do layouts.iz. $mode: solid (por omissão) ou overlay (transparente sobre o hero, sólido ao fazer scroll; ver izzy.js). --}}
@php
    $navItems = trans('nav.items');
    $cta = trans('nav.cta');
@endphp
<header class="iz-header" id="iz-header" data-header="{{ $mode ?? 'solid' }}">
    <div class="iz-container iz-header__bar">
        <a class="iz-brand" href="{{ localized_route('frontend.home') }}" aria-label="{{ __('nav.home') }}">@include('frontend.partials.iz.logo', ['loading' => 'eager', 'priority' => true])</a>

        <nav class="iz-nav" aria-label="{{ __('nav.label') }}">
            <ul class="iz-nav__list">
                @foreach($navItems as $item)
                <li><a href="{{ localized_route($item['route']) }}" class="iz-nav__link" @if(request()->routeIs($item['active'] ?? $item['route'])) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="iz-header__actions">
            <x-iz.language-switcher class="iz-header__lang" />
            <a href="{{ localized_route($cta['route']) }}" class="iz-btn iz-btn--primary iz-header__cta">{{ $cta['label'] }}</a>
            <a href="#iz-menu" class="iz-icon-btn iz-header__toggle" data-menu-toggle aria-controls="iz-menu" aria-expanded="false" aria-label="{{ __('site.a11y.menu_open') }}"><x-iz.icon name="menu" /></a>
        </div>
    </div>
</header>
