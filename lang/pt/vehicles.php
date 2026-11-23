<?php

// Listagem pública de viaturas (/viaturas) e cartão de viatura partilhado.
return [
    // SEO: mesmos textos da listagem anterior (não mudar sem cuidado: posições no Google).
    'seo' => [
        'title' => 'Carros Usados em Portugal | Compra e Venda | Izzycar',
        'description' => 'Encontre carros usados de qualidade em Portugal. A Izzycar oferece opções confiáveis para compra e venda de veículos, com garantia e transparência.',
        'og_title' => 'Carros Usados em Portugal | Izzycar',
        'og_description' => 'Encontre carros usados de qualidade em Portugal. Viaturas selecionadas com rigor pela Izzycar — especialista em importação automóvel.',
        'twitter_description' => 'Encontre carros usados de qualidade em Portugal. Viaturas selecionadas com rigor pela Izzycar.',
        'breadcrumb_home' => 'Início',
        'breadcrumb_list' => 'Carros Usados',
    ],

    'page' => [
        'breadcrumb' => 'Viaturas',
        'eyebrow' => 'Viaturas usadas',
        'title' => 'Encontre o seu carro',
        'intro' => 'Viaturas usadas, selecionadas com rigor e transparência.',
        'results' => 'Viaturas disponíveis',
    ],

    'filters' => [
        'title' => 'Filtros',
        'toggle' => 'Filtros',
        'active' => '{0}|{1}(1 ativo)|[2,*](:count ativos)',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'year' => 'Ano',
        'fuel' => 'Combustível',
        'all_brands' => 'Todas as marcas',
        'all_models' => 'Todos os modelos',
        'all_years' => 'Todos os anos',
        'all_fuels' => 'Todos',
        'apply' => 'Aplicar filtros',
        'clear' => 'Limpar filtros',
        'loading' => 'A atualizar resultados…',
        'error' => 'Não foi possível atualizar os resultados. Tente novamente.',
    ],

    'count' => '{0}Nenhuma viatura|{1}1 viatura|[2,*]:count viaturas',

    'empty' => [
        'filtered' => 'Não há viaturas com estes filtros.',
        'none' => 'De momento não há viaturas disponíveis.',
    ],

    'card' => [
        'no_photo' => 'Sem fotografia',
        'km' => ':km km',
    ],

    'status' => [
        'reservado' => 'Reservado',
        'vendido' => 'Vendido',
    ],

    'cta' => [
        'title' => 'Não encontra o que procura?',
        'text' => 'Procuramos e importamos o carro que quer.',
        'button' => 'Pedir proposta de importação',
    ],
];
