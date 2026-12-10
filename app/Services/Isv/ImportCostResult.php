<?php

namespace App\Services\Isv;

/** services: commission, inspection, transport, imt, ipo, registration, plates, fixed. */
final readonly class ImportCostResult
{
    public function __construct(
        public IsvResult $isv,
        public float $carValue,
        public array $services,
        public float $servicesTotal,
        public float $totalCost,
    ) {
    }
}
