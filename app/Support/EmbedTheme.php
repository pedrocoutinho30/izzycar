<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Personalização do formulário incorporado (iframe) a partir da query string:
 * ?cor=RRGGBB (primária), ?cor2=RRGGBB (secundária), ?logo=https://…, ?nome=Parceiro e ?angariador=CODIGO.
 * Tudo é validado aqui, porque os valores acabam em CSS e num <img src>.
 */
class EmbedTheme
{
    public static function color(?string $value): ?string
    {
        $value = ltrim(trim((string) $value), '#');

        return preg_match('/^(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value) ? '#'.strtolower($value) : null;
    }

    public static function logo(?string $value): ?string
    {
        $value = trim((string) $value);

        // Só https e sem caracteres que permitam sair do atributo; o Blade ainda escapa.
        if ($value === '' || strlen($value) > 500 || ! preg_match('#^https://[^\s"\'<>]+$#i', $value)) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    /** @return array{primary: ?string, secondary: ?string, logo: ?string, name: ?string, auto: bool, partner: ?string} */
    public static function fromRequest(Request $request): array
    {
        $partner = trim((string) $request->query('angariador'));
        // Nome do parceiro para a referência de parceria: texto simples, sem tags.
        $name = trim(preg_replace('/\s+/', ' ', strip_tags((string) $request->query('nome'))));

        return [
            'primary' => self::color($request->query('cor')),
            'secondary' => self::color($request->query('cor2')),
            'logo' => self::logo($request->query('logo')),
            // Pedido pelo embed.js: a altura do iframe acompanha o conteúdo, por isso não há scroll interno.
            'auto' => $request->query('auto') === '1',
            'name' => $name !== '' ? mb_substr($name, 0, 80) : null,
            'partner' => preg_match('/^[A-Za-z0-9_-]{1,100}$/', $partner) ? $partner : null,
        ];
    }
}
