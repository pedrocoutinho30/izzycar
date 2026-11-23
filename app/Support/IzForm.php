<?php

namespace App\Support;

/**
 * Apoio aos campos de formulário do design system (<x-iz.field>, <x-iz.input>…):
 * ids estáveis, chave de validação, erro e valor antigo a partir do nome do campo.
 */
class IzForm
{
    /** `buyer[type]` ⇒ `buyer-type` (id válido e igual entre rótulo e controlo). */
    public static function id(string $name): string
    {
        return trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');
    }

    /** `buyer[type]` ⇒ `buyer.type` (chave do validador). */
    public static function key(string $name): string
    {
        return trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    }

    /** Erro explícito, ou o primeiro do saco de erros partilhado com as views. */
    public static function error(?string $name, ?string $error = null): ?string
    {
        if ($error !== null && $error !== '') {
            return $error;
        }
        if ($name === null) {
            return null;
        }
        $bag = view()->shared('errors');

        return $bag && $bag->has(self::key($name)) ? $bag->first(self::key($name)) : null;
    }

    /** Valor submetido anteriormente (só quando há sessão no pedido). */
    public static function old(?string $name, mixed $default = null): mixed
    {
        if ($name === null || ! request()->hasSession()) {
            return $default;
        }

        return request()->old(self::key($name), $default);
    }

    /** Ids para `aria-describedby`, pela ordem: dica, erro. */
    public static function describedBy(string $id, ?string $hint, ?string $error): ?string
    {
        $ids = array_filter([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null]);

        return $ids ? implode(' ', $ids) : null;
    }
}
