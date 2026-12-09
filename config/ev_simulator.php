<?php

// Valores de referência do simulador de mobilidade elétrica. São o ponto de partida: o backoffice
// (Setting "ev_simulator_config") sobrepõe-os. Cada simulação guarda uma cópia dos valores usados.
return [
    'fuel_prices' => ['diesel' => 1.70, 'petrol' => 1.80],
    'electricity' => ['home' => 0.20, 'work' => 0.25, 'public' => 0.55],
    // kWh/100 km já com perdas de carregamento (não somar perdas outra vez).
    'consumption' => ['citadino' => 14, 'compacto' => 16, 'familiar' => 17, 'suv' => 21, 'unknown' => 18],
    'maintenance_saving' => 200,
    'charger_cost' => 800,
    'power' => ['home' => 2.3, 'work' => 7.4],
    // Quilómetros representativos de cada intervalo.
    'annual_km' => ['lt10' => 7500, '10_20' => 15000, '20_30' => 25000, 'gt30' => 35000],
    'daily_km' => ['up_30' => 20, '30_70' => 50, '70_150' => 110, 'gt150' => 180],
    // Horas representativas (conservadoras) de cada intervalo de tempo disponível.
    'hours' => ['up_2h' => 1.5, '2_5h' => 3.5, 'overnight' => 8],
    // % de carregamento (casa/trabalho/público) por perfil.
    'mix' => [
        'home' => ['home' => 80, 'work' => 0, 'public' => 20],
        'home_work' => ['home' => 60, 'work' => 30, 'public' => 10],
        'work' => ['home' => 0, 'work' => 70, 'public' => 30],
        'public' => ['home' => 0, 'work' => 0, 'public' => 100],
    ],
    'budget' => ['min' => 5000, 'max' => 80000, 'step' => 1000, 'default' => 25000],
];
