<?php

// Venda (frontend.selling). O SellingController (inalterado) renderiza a view frontend.legalization com a
// página "venda-automovel" do CMS; a view escolhe este ficheiro pelo slug. O subtítulo, a descrição e os
// passos vêm do CMS. Não há "para quem é", "o que inclui" nem FAQ: o site não tinha texto para isso.
// Frases novas em pedro-review.md (T8).
return [
    'eyebrow' => 'Venda de viaturas',
    'title' => 'Venda automóvel',
    'breadcrumb' => 'Venda automóvel',
    'cta_primary' => 'Ver viaturas',
    'cta_phone' => 'Ligar agora',

    'steps' => [
        'eyebrow' => 'Passo a passo',
        'title' => 'Como funciona',
    ],

    'cta' => [
        'title' => 'Procura o seu próximo carro?',
        'text' => 'Veja as viaturas disponíveis ou fale connosco.',
    ],

    'schema' => [
        'breadcrumb' => 'Venda Automóvel',
    ],
];
