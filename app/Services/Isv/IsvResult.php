<?php

namespace App\Services\Isv;

/**
 * Resultado do cálculo. `breakdown` é null para elétricos; senão tem as chaves:
 * engine_component, environmental_component, applicable_rate (0-1), applicable_amount,
 * age_bracket, age_reduction_rate (0-1), engine_reduction, environmental_reduction,
 * particles_surcharge, particles_reduction, total.
 */
final readonly class IsvResult
{
    public function __construct(
        public float $isv,
        public bool $eletrico,
        public ?array $breakdown,
    ) {
    }
}
