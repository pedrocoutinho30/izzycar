<?php

namespace App\Services;

use App\Models\ImportDeal;
use App\Models\Setting;

/** Cálculos da análise financeira e definições da funcionalidade (Setting, nunca valores comerciais no código). */
class ImportDealPricing
{
    public const CHANNELS = ['instagram', 'facebook', 'whatsapp', 'organica', 'direto', 'angariador', 'outras'];

    /** Preço chave na mão: custos individuais (modo detalhado) ou o valor introduzido (modo manual). */
    public static function turnkey(ImportDeal $d): ?float
    {
        if ($d->pricing_mode === 'manual') {
            return $d->turnkey_manual !== null && (float) $d->turnkey_manual > 0 ? (float) $d->turnkey_manual : null;
        }
        if ($d->purchase_price === null || (float) $d->purchase_price <= 0) {
            return null;
        }
        $total = (float) $d->purchase_price;
        foreach (ImportDeal::COST_FIELDS as $f) {
            $total += (float) $d->{$f};
        }

        return round($total, 2);
    }

    /** Preenche turnkey_price, savings_amount e savings_percent (null sem referência nacional). */
    public static function apply(ImportDeal $d): void
    {
        $turnkey = self::turnkey($d);
        $ref = $d->reference_price !== null && (float) $d->reference_price > 0 ? (float) $d->reference_price : null;
        $d->turnkey_price = $turnkey;
        if ($turnkey === null || $ref === null) {
            $d->savings_amount = null;
            $d->savings_percent = null;

            return;
        }
        $d->savings_amount = round($ref - $turnkey, 2);
        $d->savings_percent = round(($ref - $turnkey) / $ref * 100, 2);
    }

    /** Poupança só aparece com referência, valor positivo e a opção de mostrar referência ligada. Nunca negativa. */
    public static function savingsVisible(ImportDeal $d): bool
    {
        return self::setting('show_reference', true)
            && $d->savings_amount !== null && (float) $d->savings_amount > 0;
    }

    public static function setting(string $key, mixed $default = null): mixed
    {
        $v = Setting::cachedValue("import_deals_{$key}");
        if ($v === null || $v === '') {
            return $default;
        }

        return is_bool($default) ? in_array((string) $v, ['1', 'true', 'on'], true) : $v;
    }

    public static function enabled(): bool
    {
        return self::setting('enabled', true);
    }

    /** Oportunidades da homepage: ativas, destaques primeiro; vazio se a opção ou a funcionalidade estiver desligada. */
    public static function homeDeals(): \Illuminate\Support\Collection
    {
        if (! self::enabled() || ! self::setting('home', false)) {
            return collect();
        }
        $max = max(1, min(12, (int) self::setting('home_max', 3)));

        return ImportDeal::live()->with('photos')->orderByDesc('featured')->orderBy('sort_order')->orderByDesc('published_at')->limit($max)->get();
    }

    /** Itens do menu com «Oportunidades» a seguir a «Viaturas» (só se ligado nas definições; por omissão fica desligado). */
    public static function navItems(array $items, mixed $deal): array
    {
        if (! is_array($deal) || ! self::inMenu()) {
            return $items;
        }
        $out = [];
        foreach ($items as $item) {
            $out[] = $item;
            if (($item['route'] ?? null) === 'vehicles.list') {
                $out[] = $deal;
            }
        }

        return $out;
    }

    public static function inMenu(): bool
    {
        return self::enabled() && self::setting('menu', false);
    }

    /** Valores padrão dos custos (definições), para pré-preencher o formulário. */
    public static function costDefaults(): array
    {
        $out = [];
        foreach (['transport' => 'transport_cost', 'inspection' => 'inspection_cost', 'legalization' => 'legalization_cost',
            'registration' => 'registration_cost', 'fees' => 'fees_cost'] as $key => $field) {
            $v = self::setting("default_{$key}");
            if ($v !== null) {
                $out[$field] = $v;
            }
        }

        return $out;
    }

    /** Canal a partir de utm_source ou do referer. */
    public static function channel(?string $utm, ?string $referer, ?string $angariador = null): string
    {
        $utm = strtolower(trim((string) $utm));
        if ($angariador) {
            return 'angariador';
        }
        $map = ['instagram' => 'instagram', 'ig' => 'instagram', 'facebook' => 'facebook', 'fb' => 'facebook', 'whatsapp' => 'whatsapp', 'wa' => 'whatsapp'];
        if ($utm !== '') {
            return $map[$utm] ?? 'outras';
        }
        $host = strtolower((string) parse_url((string) $referer, PHP_URL_HOST));
        if ($host === '' || str_contains($host, 'izzycar')) {
            return 'direto';
        }
        foreach (['instagram' => 'instagram', 'facebook' => 'facebook', 'fb.com' => 'facebook', 'whatsapp' => 'whatsapp'] as $needle => $ch) {
            if (str_contains($host, $needle)) {
                return $ch;
            }
        }
        foreach (['google.', 'bing.', 'duckduckgo.', 'ecosia.', 'yahoo.'] as $se) {
            if (str_contains($host, $se)) {
                return 'organica';
            }
        }

        return 'outras';
    }
}
