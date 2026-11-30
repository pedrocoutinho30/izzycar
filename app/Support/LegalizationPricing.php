<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Preços das modalidades de legalização (secção de preços da página /legalizacao).
 *
 * Vivem na tabela `settings` (mesma cache de Setting::cached(), invalidada a cada escrita), por isso a edição no
 * backoffice reflete-se no site sem deploy. Se uma linha ainda não existir, vale o valor inicial de DEFAULTS.
 * Os preços são partilhados por todos os idiomas; só a formatação da moeda depende do idioma ativo.
 */
class LegalizationPricing
{
    public const KEY_VISIBLE = 'legalization_prices_visible';
    public const KEY_STANDARD = 'legalization_standard_price';
    public const KEY_COMPLETE = 'legalization_complete_price';

    public const DEFAULTS = [
        self::KEY_VISIBLE => true,
        self::KEY_STANDARD => 270.6,
        self::KEY_COMPLETE => 399.0,
    ];

    /** Título legível de cada definição (campo "title" da tabela settings). */
    public const TITLES = [
        self::KEY_VISIBLE => 'Legalizações: mostrar preços',
        self::KEY_STANDARD => 'Legalizações: preço Standard (IVA incluído)',
        self::KEY_COMPLETE => 'Legalizações: preço Completa (IVA incluído)',
    ];

    public static function visible(): bool
    {
        $row = Setting::cached()->firstWhere('label', self::KEY_VISIBLE);

        // Sem linha: vale o valor inicial (visível). Com linha: só "1"/"true" mostra (o toggle desligado guarda "0").
        return $row === null
            ? self::DEFAULTS[self::KEY_VISIBLE]
            : filter_var($row->value, FILTER_VALIDATE_BOOLEAN);
    }

    /** Standard: preço final ao cliente, IVA já incluído (sem cálculo de IVA). */
    public static function standard(): float
    {
        return self::number(self::KEY_STANDARD);
    }

    /** Completa: preço final ao cliente, IVA já incluído. */
    public static function complete(): float
    {
        return self::number(self::KEY_COMPLETE);
    }

    /** Valor monetário formatado no idioma ativo; sem casas decimais quando o valor é inteiro (120 €, 147,60 €). */
    public static function money(float $v): string
    {
        return iz_money($v, 'EUR', floor($v) === $v ? 0 : 2);
    }

    private static function number(string $key): float
    {
        $value = Setting::cached()->firstWhere('label', $key)?->value;

        return is_numeric($value) ? (float) $value : self::DEFAULTS[$key];
    }
}
