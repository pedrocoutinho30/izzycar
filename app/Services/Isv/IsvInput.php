<?php

namespace App\Services\Isv;

use Carbon\CarbonInterface;

/** Entradas do cálculo do ISV (mesmos campos e valores do simulador do site). */
final readonly class IsvInput
{
    public function __construct(
        public string $paisMatricula,        // uniao-europeia | outro
        public string $estadoViatura,        // usado | novo
        public CarbonInterface $dataMatricula,
        public string $combustivel,          // gasolina | diesel | eletrico
        public int|float|string|null $cilindrada,
        public int|float|string|null $co2,
        public ?string $tipoMedicao,         // WLTP | NEDC
        public ?string $emissaoParticulas,   // +0.0001 | -0.0001 | '0'
        public string $tipoVeiculo,          // passageiros | hibrido | hibrido_plug_in
        public ?string $autonomia,           // igual_superior | inferior
    ) {
    }
}
