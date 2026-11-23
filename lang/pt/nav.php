<?php

// Navegação principal do site público (header e menu móvel). Não depende das tabelas Menu/MenuItem.
// `active`: padrão de nomes de rota em que a entrada fica marcada como atual.
return [
    'label' => 'Navegação principal',
    'menu' => 'Menu',
    'home' => 'Izzycar, página inicial',
    'items' => [
        ['label' => 'Importação', 'route' => 'frontend.import', 'active' => 'frontend.import'],
        ['label' => 'Legalização', 'route' => 'frontend.legalization', 'active' => 'frontend.legalization'],
        ['label' => 'Viaturas', 'route' => 'vehicles.list', 'active' => 'vehicles.*'],
        ['label' => 'Simulador', 'route' => 'frontend.cost-simulator', 'active' => 'frontend.cost-simulator*'],
        ['label' => 'Notícias', 'route' => 'frontend.news', 'active' => 'frontend.news*'],
    ],
    'cta' => ['label' => 'Pedir proposta', 'route' => 'frontend.form-import'],
];
