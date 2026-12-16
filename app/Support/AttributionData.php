<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Origem de uma visita (UTM, gclid/fbclid, primeira página, referrer), enviada pelo
 * browser em `tracking[...]`. Os valores vêm de um cliente não confiável: são limpos,
 * truncados e só servem para relatórios — nunca para decisões de negócio ou permissões.
 */
class AttributionData
{
    private const MAX = 150;
    private const MAX_URL = 500;

    private const UTM = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];

    /** @return array<string, mixed> colunas de cost_simulators (todas presentes, NULL quando vazias) */
    public static function fromRequest(Request $request): array
    {
        $in = $request->input('tracking');
        $in = is_array($in) ? $in : [];

        $out = [];
        foreach (self::UTM as $k) {
            $out[$k] = self::token($in[$k] ?? null);
            $out['first_'.$k] = self::token($in['first_'.$k] ?? null);
        }
        $out['gclid'] = self::token($in['gclid'] ?? null);
        $out['fbclid'] = self::token($in['fbclid'] ?? null);
        $out['landing_page'] = self::path($in['landing_page'] ?? null);
        $out['referrer'] = self::referrer($in['referrer'] ?? null);
        $out['first_touch_at'] = self::date($in['first_at'] ?? null);

        return $out;
    }

    /** Valor curto sem dados pessoais: só letras, números e pontuação comum de campanhas. */
    private static function token(mixed $v, int $max = self::MAX): ?string
    {
        if (! is_string($v)) {
            return null;
        }
        $v = trim($v);
        if ($v === '' || str_contains($v, '@')) { // um email num UTM é dado pessoal: descartar
            return null;
        }
        $v = preg_replace('/[^\p{L}\p{N} _.\-+%:,|~]/u', '', $v) ?? '';

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    /** Só o caminho (sem query string, que podia trazer dados pessoais). */
    private static function path(mixed $v): ?string
    {
        if (! is_string($v) || $v === '') {
            return null;
        }
        $path = parse_url($v, PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/') || str_contains($path, '@')) {
            return null;
        }
        $path = preg_replace('/[^\p{L}\p{N}_.\-+%\/~]/u', '', $path) ?? '';

        return $path === '' ? null : mb_substr($path, 0, self::MAX_URL);
    }

    /** Só domínio + caminho do site de origem, sem query string. */
    private static function referrer(mixed $v): ?string
    {
        if (! is_string($v) || $v === '') {
            return null;
        }
        $p = parse_url($v);
        if (! is_array($p) || empty($p['host']) || ! in_array($p['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }
        $out = strtolower($p['host']).($p['path'] ?? '');
        $out = preg_replace('/[^\p{L}\p{N}_.\-+%\/~:]/u', '', $out) ?? '';

        return $out === '' ? null : mb_substr($out, 0, self::MAX_URL);
    }

    /** Data de aquisição declarada pelo browser: aceite só se for válida e não for futura. */
    private static function date(mixed $v): ?Carbon
    {
        if (! is_string($v) || $v === '' || strlen($v) > 40) {
            return null;
        }
        try {
            $d = Carbon::parse($v);
        } catch (\Throwable) {
            return null;
        }

        return $d->isFuture() || $d->year < 2020 ? null : $d;
    }
}
