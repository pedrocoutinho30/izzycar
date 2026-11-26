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
        'whatsapp' => $footWa ? 'https://wa.me/'.$footWa : null,
    ]);
@endphp
<footer class="iz-footer" aria-label="{{ __('footer.label') }}">
    <div class="iz-container">
        <div class="iz-footer__top">
            <div class="iz-footer__brand">
                <a class="iz-brand" href="{{ localized_route('frontend.home') }}" aria-label="{{ __('nav.home') }}">@include('frontend.partials.iz.logo')</a>
                <p class="iz-footer__tagline">{{ __('footer.tagline') }}</p>
                @if($socials)
                <ul class="iz-footer__social" aria-label="{{ __('footer.social_label') }}">
                    @foreach($socials as $key => $url)
                    <li><a class="iz-footer__social-link" href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ __('footer.'.$key) }}"><x-iz.icon :name="$key" size="22" /></a></li>
                    @endforeach
                </ul>
                @endif

                {{-- Newsletter: mesmo endpoint, campos e anti-spam do rodapé antigo; envio por fetch (script abaixo). --}}
                <form class="iz-newsletter" id="izNewsletterForm" action="{{ route('newsletter.subscribe') }}" method="post">
                    @csrf
                    @include('frontend.partials._honeypot')
                    <h2 class="iz-footer__title iz-newsletter__title">{{ __('footer.newsletter.title') }}</h2>
                    <p class="iz-newsletter__text">{{ __('footer.newsletter.text') }}</p>
                    <label for="iz-newsletter-email" class="iz-visually-hidden">{{ __('footer.newsletter.label') }}</label>
                    <div class="iz-newsletter__row">
                        <input type="email" name="email" id="iz-newsletter-email" class="iz-newsletter__input" placeholder="{{ __('footer.newsletter.label') }}" autocomplete="email" required>
                        <button type="submit" class="iz-btn iz-btn--primary iz-newsletter__btn">{{ __('footer.newsletter.submit') }}</button>
                    </div>
                    <p id="izNewsletterStatus" class="iz-newsletter__status" role="status" aria-live="polite"></p>
                </form>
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
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $footPhone) }}"><x-iz.icon name="phone" size="20" />{{ $footPhone }}</a></li>
                        @endif
                        @if($footEmail)
                        <li><a href="mailto:{{ $footEmail }}"><x-iz.icon name="mail" size="20" />{{ $footEmail }}</a></li>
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

<script>
(function () {
    const form   = document.getElementById('izNewsletterForm');
    const status = document.getElementById('izNewsletterStatus');
    if (!form) return;
    const msg = @json(['success' => __('footer.newsletter.success'), 'error' => __('footer.newsletter.error')]);

    function show(type, text) {
        status.className = 'iz-newsletter__status is-' + type;
        status.textContent = text;
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        status.textContent = '';

        const formData = new FormData(form);

        try {
            const res  = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': formData.get('_token') },
                body: formData,
            });
            const data = await res.json();
            if (res.ok && data.success) {
                show('success', msg.success);
                form.reset();
            } else {
                show('error', data.message ?? msg.error);
                btn.disabled = false;
            }
        } catch {
            show('error', msg.error);
            btn.disabled = false;
        }
    });
})();
</script>
