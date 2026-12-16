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
        // Com "children": entrada com sub-menu (não tem link próprio).
        ['label' => 'Simuladores', 'active' => 'frontend.*simulator*', 'children' => [
            ['label' => 'Simulador de importação', 'route' => 'frontend.cost-simulator', 'active' => 'frontend.cost-simulator*'],
            ['label' => 'Simulador de mobilidade elétrica', 'route' => 'frontend.ev-simulator', 'active' => 'frontend.ev-simulator*'],
        ]],
        ['label' => 'Notícias', 'route' => 'frontend.news', 'active' => 'frontend.news*'],
    ],
    // Inserida a seguir a «Viaturas» só se a funcionalidade e a opção de menu estiverem ligadas (ImportDealPricing::inMenu).
    'deals' => ['label' => 'Oportunidades', 'route' => 'frontend.import-deals.index', 'active' => 'frontend.import-deals.*'],
    'cta' => ['label' => 'Pedir proposta', 'route' => 'frontend.form-import'],
];
