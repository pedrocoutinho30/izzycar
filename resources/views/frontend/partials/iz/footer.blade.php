{{-- Rodapé do layouts.iz: 3 colunas (serviços, empresa/legal, contacto), redes sociais e preferências de cookies.
     Contactos vêm das definições ($iz_phone, $iz_email, $iz_address, $iz_fb, $iz_ig do layout). --}}
@php
    $footPhone = $iz_phone ?? '';
    $footEmail = $iz_email ?? '';
    $footAddress = $iz_address ?? '';
    $footWa = preg_replace('/\D+/', '', $footPhone);
    $socials = array_filter([
        'facebook' => $iz_fb ?? null,
        'instagram' => $iz_ig ?? null,
    ]);
@endphp
<footer class="iz-footer" aria-label="{{ __('footer.label') }}">
    <div class="iz-container">
        <div class="iz-footer__top">
            <div class="iz-footer__brand">
                <a class="iz-brand" href="{{ localized_route('frontend.home') }}" aria-label="{{ __('nav.home') }}">{{ __('seo.site_name') }}</a>
                <p class="iz-footer__tagline">{{ __('footer.tagline') }}</p>
                @if($socials)
                <ul class="iz-footer__social" aria-label="{{ __('footer.social_label') }}">
                    @foreach($socials as $key => $url)
                    <li><a href="{{ $url }}" target="_blank" rel="noopener">{{ __('footer.'.$key) }}</a></li>
                    @endforeach
                </ul>
                @endif
            </div>

            <div class="iz-footer__cols">
                <section class="iz-footer__col" aria-labelledby="iz-footer-services">
                    <h2 class="iz-footer__title" id="iz-footer-services">{{ __('footer.services') }}</h2>
                    <ul class="iz-footer__list">
                        @foreach(trans('footer.service_links') as $link)
                        <li><a href="{{ localized_route($link['route']) }}">{{ $link['label'] }}</a></li>
                        @endforeach
                    </ul>
                </section>

                <section class="iz-footer__col" aria-labelledby="iz-footer-company">
                    <h2 class="iz-footer__title" id="iz-footer-company">{{ __('footer.company') }}</h2>
                    <ul class="iz-footer__list">
                        @foreach(trans('footer.company_links') as $link)
                        <li><a href="{{ Route::has($link['route']) ? localized_route($link['route']) : '#' }}">{{ $link['label'] }}</a></li>
                        @endforeach
                        <li><a href="{{ __('footer.complaints_url') }}" target="_blank" rel="noopener">{{ __('footer.complaints') }}</a></li>
                        <li><a href="{{ localized_route('frontend.cookies') }}" data-cookie-prefs>{{ __('footer.cookies') }}</a></li>
                    </ul>
                </section>

                <section class="iz-footer__col" aria-labelledby="iz-footer-contact">
                    <h2 class="iz-footer__title" id="iz-footer-contact">{{ __('footer.contact') }}</h2>
                    <ul class="iz-footer__list">
                        @if($footPhone)
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $footPhone) }}">{{ $footPhone }}</a></li>
                        @endif
                        @if($footWa)
                        <li><a href="https://wa.me/{{ $footWa }}" target="_blank" rel="noopener">{{ __('footer.whatsapp') }}</a></li>
                        @endif
                        @if($footEmail)
                        <li><a href="mailto:{{ $footEmail }}">{{ $footEmail }}</a></li>
                        @endif
                        @if($footAddress)
                        <li class="iz-footer__address">{{ $footAddress }}</li>
                        @endif
                    </ul>
                </section>
            </div>
        </div>

        <div class="iz-footer__bottom">
            <p>© {{ now()->year }} {{ __('seo.site_name') }}. {{ __('footer.rights') }}</p>
        </div>
    </div>
</footer>
