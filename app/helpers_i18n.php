<?php

use App\Support\Locale;

if (! function_exists('locale_url')) {
    /** URL absoluto de um caminho, com prefixo de idioma quando há mais de um ativo e não é o default. */
    function locale_url(string $path, ?string $locale = null): string
    {
        $locale = $locale ?: Locale::current();
        $path = '/'.ltrim($path, '/');

        if (Locale::isMultilingual() && $locale !== Locale::defaultLocale()) {
            $path = '/'.$locale.($path === '/' ? '' : $path);
        }

        return url($path);
    }
}

if (! function_exists('localized_route')) {
    function localized_route(string $name, array $params = [], ?string $locale = null): string
    {
        $locale = $locale ?: Locale::current();
        $path = route($name, $params, false);

        return locale_url($path, $locale);
    }
}

if (! function_exists('iz_money')) {
    function iz_money(float $v, string $currency = 'EUR', int $decimals = 0): string
    {
        $f = new NumberFormatter(Locale::intl(), NumberFormatter::CURRENCY);
        $f->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
        $f->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        // Metade para cima (27 900,50 → 27 901), como round()/number_format(): o preço mostrado, o do JSON-LD
        // (Offer.price) e o da meta description têm de coincidir. O ICU arredonda por omissão para o par.
        $f->setAttribute(NumberFormatter::ROUNDING_MODE, NumberFormatter::ROUND_HALFUP);

        return $f->formatCurrency($v, $currency);
    }
}

if (! function_exists('iz_number')) {
    function iz_number(float $v, int $decimals = 0): string
    {
        $f = new NumberFormatter(Locale::intl(), NumberFormatter::DECIMAL);
        $f->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        $f->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
        // Metade para cima, como iz_money() (também formata valores em euros, p. ex. no resultado do simulador).
        $f->setAttribute(NumberFormatter::ROUNDING_MODE, NumberFormatter::ROUND_HALFUP);

        return $f->format($v);
    }
}

if (! function_exists('iz_date')) {
    function iz_date($date, string $format = 'd MMM y'): string
    {
        $ts = $date instanceof DateTimeInterface ? $date->getTimestamp() : strtotime(trim((string) $date));
        if ($ts === false) { // nulo, vazio ou texto que não é data: nada de 1 jan 1970
            return '';
        }
        $f = new IntlDateFormatter(Locale::intl(), IntlDateFormatter::NONE, IntlDateFormatter::NONE, date_default_timezone_get(), IntlDateFormatter::GREGORIAN, $format);

        return (string) $f->format($ts);
    }
}
