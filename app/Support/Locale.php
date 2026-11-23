<?php

namespace App\Support;

use Illuminate\Http\Request;

class Locale
{
    /** Idiomas ativos (sempre subconjunto dos disponíveis). */
    public static function enabled(): array
    {
        $available = array_keys(config('locales.available', []));
        $enabled = array_values(array_intersect((array) config('locales.enabled', ['pt']), $available));

        return $enabled ?: [static::defaultLocale()];
    }

    public static function defaultLocale(): string
    {
        return (string) config('locales.default', 'pt');
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    public static function isMultilingual(): bool
    {
        return count(static::enabled()) > 1;
    }

    /** Locale ICU (ex.: pt_PT) do idioma indicado ou do atual. */
    public static function intl(?string $locale = null): string
    {
        $locale = $locale ?: static::current();

        return config("locales.available.$locale.intl") ?? 'pt_PT';
    }

    /** Idioma indicado pelo prefixo da URL, se ativo. */
    public static function fromPrefix(Request $request): ?string
    {
        $first = $request->segment(1);

        return $first && in_array($first, static::enabled(), true) ? $first : null;
    }

    /**
     * Ordem: prefixo da URL, cookie, Accept-Language, default. Sempre filtrado pelos ativos.
     */
    public static function resolve(Request $request): string
    {
        $enabled = static::enabled();

        if ($prefix = static::fromPrefix($request)) {
            return $prefix;
        }

        $cookie = $request->cookie(config('locales.cookie', 'iz_locale'));
        if (is_string($cookie) && in_array($cookie, $enabled, true)) {
            return $cookie;
        }

        foreach (static::parseAcceptLanguage((string) $request->header('Accept-Language', '')) as $code) {
            if (in_array($code, $enabled, true)) {
                return $code;
            }
        }

        $default = static::defaultLocale();

        return in_array($default, $enabled, true) ? $default : $enabled[0];
    }

    /** Códigos de língua (2 letras) por ordem de preferência (q). */
    protected static function parseAcceptLanguage(string $header): array
    {
        $items = [];
        foreach (explode(',', $header) as $i => $part) {
            $bits = explode(';', trim($part));
            $tag = strtolower(trim($bits[0]));
            if ($tag === '' || $tag === '*') {
                continue;
            }
            $q = 1.0;
            if (isset($bits[1]) && preg_match('/q=([0-9.]+)/', $bits[1], $m)) {
                $q = (float) $m[1];
            }
            $items[] = [substr($tag, 0, 2), $q, $i];
        }
        usort($items, fn ($a, $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);

        return array_values(array_unique(array_column($items, 0)));
    }
}
