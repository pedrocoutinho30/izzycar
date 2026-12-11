<?php

namespace App\Support;

/**
 * Apresentação de testemunhos no site público: o texto é sempre o original,
 * apenas encurtado (nunca reescrito), e as iniciais vêm do nome real.
 */
final class ReviewText
{
    /**
     * Encurta no fim de uma palavra, seguro para multibyte (conta caracteres, não bytes).
     * Texto que cabe no limite volta como está (só sem espaços nas pontas).
     */
    public static function excerpt(?string $text, int $limit = 320): string
    {
        $text = trim((string) $text);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $cut = mb_substr($text, 0, $limit);

        // Se o caráter seguinte não é espaço, o corte caiu a meio de uma palavra: recua até ao último espaço.
        if (! preg_match('/^\s/u', mb_substr($text, $limit, 1)) && preg_match('/^(.*\S)\s+\S*$/su', $cut, $m)) {
            $cut = $m[1];
        }

        // Sem espaço/pontuação de fim de frase antes das reticências.
        $cut = preg_replace('/[\s,;:.\-–—…!?]+$/u', '', $cut) ?? $cut;

        return $cut.'…';
    }

    /** Nota para mostrar ("5", "4,5"): uma casa decimal só quando existe, vírgula decimal. */
    public static function score(float|int|string|null $rating): string
    {
        $text = number_format((float) $rating, 1, ',', '');

        return str_ends_with($text, ',0') ? substr($text, 0, -2) : $text;
    }

    /** 1–2 iniciais (primeira e última palavra que começam por letra); '' se o nome não tiver nenhuma. */
    public static function initials(?string $name): string
    {
        $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = [];
        foreach ($words as $word) {
            if (preg_match('/^\p{L}/u', $word, $m)) {
                $letters[] = $m[0];
            }
        }
        if ($letters === []) {
            return '';
        }

        $first = $letters[0];
        $last = count($letters) > 1 ? end($letters) : '';

        return mb_strtoupper($first.$last);
    }
}
