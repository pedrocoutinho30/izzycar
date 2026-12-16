{{-- Origem do contacto (UTM, gclid/fbclid, primeira página). Preenchido por public/js/izzy-utm.js;
     fica vazio sem campanha identificada. Validado em App\Support\AttributionData. --}}
@foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid', 'first_utm_source', 'first_utm_medium', 'first_utm_campaign', 'first_utm_content', 'first_utm_term', 'landing_page', 'referrer', 'first_at'] as $campo)
    <input type="hidden" name="tracking[{{ $campo }}]" value="" data-utm-field="{{ $campo }}">
@endforeach
