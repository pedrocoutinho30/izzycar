<?php

namespace App\Enums;

/** Estado de uma Oportunidade de Importação. "Agendada" e "Expirada" são aplicadas pelas datas (ver ImportDeal::effectiveStatus). */
enum ImportDealStatus: string
{
    use HasOptions;

    case Rascunho = 'rascunho';
    case Agendada = 'agendada';
    case Publicada = 'publicada';
    case Indisponivel = 'indisponivel';
    case Expirada = 'expirada';
    case Arquivada = 'arquivada';

    public function label(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::Agendada => 'Agendada',
            self::Publicada => 'Publicada',
            self::Indisponivel => 'Indisponível',
            self::Expirada => 'Expirada',
            self::Arquivada => 'Arquivada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Rascunho => 'secondary',
            self::Agendada => 'info',
            self::Publicada => 'success',
            self::Indisponivel => 'warning',
            self::Expirada => 'dark',
            self::Arquivada => 'light',
        };
    }
}
