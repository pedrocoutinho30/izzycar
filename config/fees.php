<?php

/*
|--------------------------------------------------------------------------
| Honorários de importação — valores iniciais
|--------------------------------------------------------------------------
| honorários = MAX(minimum_fee, preço de aquisição × fee_percentage / 100), ambos com IVA incluído.
| Estes valores só valem enquanto não existirem nas Configurações do backoffice
| (Configurações → Honorários), que têm prioridade. Ver App\Services\ImportFeeCalculator.
*/
return [
    // Honorário mínimo, IVA incluído (615 € = 500 € + 115 € de IVA a 23%).
    'minimum_fee' => 615,

    // Percentagem sobre o preço de aquisição da viatura (2.5 = 2,5%), IVA incluído.
    'fee_percentage' => 2.5,

    // Taxa de IVA (%) — só serve para decompor o valor final em base + IVA, nunca é somada por cima.
    'vat_rate' => 23,
];
