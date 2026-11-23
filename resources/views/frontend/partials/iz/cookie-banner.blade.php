{{-- Aviso de cookies do layouts.iz. Os ids (#cookieModal, #acceptAll, #rejectAll) são os que o script
     partilhado frontend.partials.iz.analytics usa; tem de ser incluído antes dele. --}}
<div id="cookieModal" class="iz-cookie" role="region" aria-label="{{ __('site.cookies.label') }}">
    <div class="iz-container iz-cookie__inner">
        <p class="iz-cookie__text">{{ __('site.cookies.text') }} <a href="{{ localized_route('frontend.cookies') }}">{{ __('site.cookies.more') }}</a></p>
        <div class="iz-cookie__actions">
            <button type="button" id="rejectAll" class="iz-btn iz-btn--secondary">{{ __('site.cookies.reject') }}</button>
            <button type="button" id="acceptAll" class="iz-btn iz-btn--primary">{{ __('site.cookies.accept') }}</button>
        </div>
    </div>
</div>
