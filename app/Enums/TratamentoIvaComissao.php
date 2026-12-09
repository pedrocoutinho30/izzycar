<?php

namespace App\Enums;

/** Como o IVA incide sobre a comissão do angariador/parceiro (sem valor, o contrato não assume nenhum). */
enum TratamentoIvaComissao: string
{
    use HasOptions;

    case Incluido = 'incluido';
    case Acrescido = 'acrescido';
    case NaoSujeito = 'nao_sujeito';

    public function label(): string
    {
        return match ($this) {
            self::Incluido => 'IVA incluído no valor',
            self::Acrescido => 'IVA acrescido ao valor',
            self::NaoSujeito => 'Isento / não sujeito a IVA',
        };
    }

    /** Frase que fica escrita no contrato. */
    public function clausula(): string
    {
        return match ($this) {
            self::Incluido => 'O valor da comissão inclui o IVA à taxa legal em vigor, quando aplicável.',
            self::Acrescido => 'O valor da comissão é acrescido do IVA à taxa legal em vigor, quando aplicável.',
            self::NaoSujeito => 'O valor da comissão não inclui IVA, por o Angariador/Parceiro se encontrar isento ou não sujeito a IVA, devendo essa situação constar do documento fiscal emitido.',
        };
    }
}
