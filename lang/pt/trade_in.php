<?php

// Retomas (frontend.trade-in, "Vendemos o seu carro"). O título, o subtítulo e o texto vêm do CMS (página
// "vendemos-o-seu-carro") ou do texto de reserva do TradeInController; aqui fica o texto fixo, tirado do
// formulário de retoma anterior. Sem prazos nem custos. Frases novas em pedro-review.md (T8).
return [
    'eyebrow' => 'Retomas',
    'breadcrumb' => 'Retomas',
    'cta_form' => 'Preencher o formulário',

    'for_whom' => [
        'title' => 'Para quem é',
        'items' => [
            'Quem quer vender o carro a um particular.',
            'Quem prefere vender a um stand ou a um profissional do setor automóvel.',
        ],
    ],

    'steps' => [
        'eyebrow' => 'Passo a passo',
        'title' => 'Como funciona',
        'items' => [
            ['title' => 'Dados do veículo', 'text' => 'Indique a marca, o modelo, o ano, os quilómetros e os extras.'],
            ['title' => 'Tipo de venda', 'text' => 'Escolha se quer vender a um particular ou a um stand/profissional.'],
            ['title' => 'Proposta', 'text' => 'Entramos em contacto consigo brevemente.'],
        ],
    ],

    'form' => [
        'eyebrow' => 'Formulário',
        'title' => 'Formulário de retoma',
        'label' => 'Pedido de retoma',

        'steps' => [
            1 => 'Veículo',
            2 => 'Extras',
            3 => 'Tipo de venda',
            4 => 'Contacto',
        ],

        'fields' => [
            'brand' => 'Marca',
            'brand_placeholder' => 'Escolha a marca',
            'model' => 'Modelo',
            'model_placeholder' => 'Escolha o modelo',
            'submodel' => 'Sub-modelo',
            'submodel_placeholder' => 'ex: 1.5 dCi Business',
            'year' => 'Ano',
            'fuel' => 'Combustível',
            'km' => 'Quilómetros',
            'body_type' => 'Tipo de carroçaria',
            'extras' => 'Extras do veículo',
            'extras_hint' => 'Selecione os extras que o seu veículo tem.',
            'sale_type' => 'A quem deseja vender?',
            'name' => 'Nome',
            'phone' => 'Telemóvel',
            'email' => 'E-mail',
            'message' => 'Mensagem',
            'message_placeholder' => 'Informações adicionais sobre o veículo…',
        ],

        'options' => [
            'fuel' => ['Gasolina' => 'Gasolina', 'Gasóleo' => 'Gasóleo', 'Híbrido' => 'Híbrido', 'Elétrico' => 'Elétrico', 'GPL' => 'GPL', 'Outro' => 'Outro'],
            'body_type' => [
                'Berlina' => 'Berlina', 'Carrinha' => 'Carrinha', 'SUV' => 'SUV', 'Coupé' => 'Coupé', 'Descapotável' => 'Descapotável',
                'Monovolume' => 'Monovolume', 'Pick-up' => 'Pick-up', 'Comercial' => 'Comercial', 'Outro' => 'Outro',
            ],
            // Valor enviado = texto (como no formulário anterior, que só tinha "Ar Condicionado").
            'extras' => [
                'Ar Condicionado', 'Navegação GPS', 'Bancos em pele', 'Teto de abrir', 'Sensores de estacionamento',
                'Câmara de marcha-atrás', 'Cruise control', 'Jantes de liga leve',
            ],
            'sale_type' => [
                'Particular' => ['label' => 'Vender a particular', 'hint' => 'Venda direta a outro cliente'],
                'Profissional' => ['label' => 'Vender a stand/profissional', 'hint' => 'Venda para profissionais do setor automóvel'],
            ],
        ],

        'submit' => 'Enviar pedido',
        'success_title' => 'Pedido enviado com sucesso!',
        'success_text' => 'Entraremos em contacto brevemente.',
    ],
];
