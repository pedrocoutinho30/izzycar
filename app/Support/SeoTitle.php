<?php

namespace App\Support;

/**
 * Composição única do <title> das páginas públicas: "<tema> | Izzycar".
 *
 * - a marca aparece uma só vez (não se repete se o tema já termina em "| Izzycar" ou começa por "Izzycar");
 * - títulos que não vêm do CMS ficam em 60 caracteres, cortados numa palavra (multibyte) e terminados em "…";
 * - títulos do CMS nunca são encurtados;
 * - $keep é um texto fixo entre o tema e a marca (ex.: "Usado à Venda") que nunca é cortado: encurta-se o tema.
 */
class SeoTitle
{
    public const MAX = 60;

    /** Remove marcas repetidas no fim ("x | Izzycar | Izzycar" passa a "x | Izzycar"). */
    public static function dedupe(string $topic): string
    {
        $b = preg_quote((string) __('seo.site_name'), '/');

        return trim(preg_replace('/(\s*\|\s*'.$b.')(\s*\|\s*'.$b.')+\s*$/iu', '$1', trim($topic)));
    }

    public static function compose(string $topic, bool $isCms = false, string $keep = ''): string
    {
        $brand = (string) __('seo.site_name');
        $suffix = (string) __('seo.title_suffix');
        $b = preg_quote($brand, '/');

        $topic = self::dedupe($topic);
        $keep = trim($keep);

        // A marca só dispensa o sufixo quando é um segmento do título (no fim, depois de | - – —, ou no início).
        $head = $topic;
        $tail = $suffix;
        if (preg_match('/^(.*?)(\s*[|\-–—]\s*'.$b.')$/iu', $topic, $m)) {
            [$head, $tail] = [$m[1], $m[2]];
        } elseif (preg_match('/^'.$b.'(?![\p{L}\p{N}])/iu', $topic)) {
            $tail = '';
        }

        $keepPart = $keep === '' ? '' : ' '.$keep;
        if (! $isCms && mb_strlen($head.$keepPart.$tail) > self::MAX) {
            $room = max(10, self::MAX - 1 - mb_strlen($tail) - mb_strlen($keepPart));
            $cut = mb_substr($head, 0, $room);
            $sp = mb_strrpos($cut, ' ');
            $head = preg_replace('/[\s,;:\-–—.]+$/u', '', $sp !== false && $sp > 10 ? mb_substr($cut, 0, $sp) : $cut).'…';
        }

        return $head.$keepPart.$tail;
    }
}
