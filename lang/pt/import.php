<?php

// Importação: página de serviço (frontend.import) e formulário em etapas (frontend.form-import).
// O título, subtítulo, descrição, passos, vantagens, custos e FAQ da página vêm do CMS (PageContent);
// aqui fica só o texto fixo. Sem prazos, custos nem impostos novos: só o que o site já dizia.
// Frases novas listadas em pedro-review.md (secção T6).
return [
    'page' => [
        'eyebrow' => 'Importação automóvel',
        'breadcrumb' => 'Importação automóvel',
        'cta_primary' => 'Pedir proposta de importação',
        'cta_simulator' => 'Simular custos',

        'for_whom' => [
            'title' => 'Para quem é',
            'items' => [
                'Quem já encontrou um anúncio na Europa e quer ajuda para o trazer.',
                'Quem sabe o carro que procura, mas ainda não encontrou o anúncio certo.',
                'Quem ainda está a decidir e quer ajuda para escolher.',
                'Particulares e empresas.',
            ],
        ],

        'includes' => [
            'title' => 'O que inclui',
            'items' => [
                'Pesquisa e negociação da viatura.',
                'Verificação da viatura antes da compra.',
                'Transporte até Portugal.',
                'Tratamento do ISV, inspeção e matrícula.',
                'Acompanhamento do início ao fim.',
            ],
        ],

        'why' => [
            'eyebrow' => 'Vantagens',
            'title' => 'Porquê importar com a Izzycar',
        ],

        'steps' => [
            'eyebrow' => 'Passo a passo',
            'title' => 'Como importamos o seu carro',
        ],

        'costs' => [
            'eyebrow' => 'Custos',
            'title' => 'Custos de importação',
            'subtitle' => 'O que compõe o custo de uma importação, explicado antes de avançar.',
            'labels' => [
                'included' => 'Incluído no serviço',
                'authorities' => 'Pago às autoridades portuguesas',
                'seller' => 'Direto ao vendedor',
            ],
            'simulator' => 'Simular custos',
        ],

        'faq' => [
            'eyebrow' => 'FAQ',
            'title' => 'Perguntas frequentes',
        ],

        'cta' => [
            'title' => 'Pronto para importar?',
            'text' => 'Receba uma proposta personalizada, sem compromisso.',
            'primary' => 'Pedir proposta',
            'whatsapp' => 'Falar pelo WhatsApp',
        ],
    ],

    // Dados estruturados (JSON-LD) da página: mesmo texto que o site já publicava.
    'schema' => [
        'service' => [
            'name' => 'Importação Automóvel Chave na Mão',
            'alternate_name' => 'Importação de carros da Alemanha e Europa',
            'description' => 'Serviço completo de importação automóvel para Portugal — pesquisa, negociação, transporte, ISV, IPO, matrícula e entrega. Processo 100% gerido pela Izzycar.',
            'service_type' => 'Importação Automóvel',
            'category' => 'Automóvel',
            'country' => 'Portugal',
            'offer' => 'Cotação personalizada de importação automóvel — peça a sua gratuitamente',
        ],
        'breadcrumb_import' => 'Importação Automóvel',
        'howto' => [
            'name' => 'Como importar um carro da Europa para Portugal',
            'description' => 'Processo completo passo a passo para importar um veículo da Alemanha ou Europa para Portugal, incluindo transporte, ISV, IPO e matrícula.',
            'cost' => 'Varia conforme o veículo e país de origem',
        ],
        'form' => [
            'name' => 'Pedido de Cotação de Importação Automóvel',
            'description' => 'Formulário para pedido de cotação gratuita de importação automóvel da Alemanha e Europa para Portugal.',
            'breadcrumb' => 'Pedido de Cotação',
        ],
    ],

    // Formulário (frontend.import-form-page). Rótulos e opções do formulário anterior.
    'form' => [
        'seo_title' => 'Pedido de Cotação de Importação Automóvel | Izzycar',
        'seo_description' => 'Peça já a sua cotação gratuita de importação automóvel. A Izzycar trata de tudo: pesquisa, negociação, transporte, ISV e matrícula. Resposta em 24h.',

        'eyebrow' => 'Importação automóvel',
        'title' => 'Pedir proposta de importação',
        'subtitle' => 'Preencha o formulário e entraremos em contacto em menos de 24 horas com uma proposta personalizada, sem compromisso.',
        'label' => 'Pedido de proposta de importação',

        'steps' => [
            1 => 'Identificação',
            2 => 'O que procura',
            3 => 'Pagamento e prazo',
            4 => 'Confirmação',
        ],

        'fields' => [
            'name' => 'Nome completo',
            'name_placeholder' => 'João Silva',
            'phone' => 'Telemóvel',
            'phone_placeholder' => '912 345 678',
            'email' => 'E-mail',
            'email_placeholder' => 'joao@exemplo.com',
            'buyer_type' => 'Particular ou Empresa',
            'source' => 'Como conheceu a Izzycar?',
            'message' => 'Mensagem adicional',
            'message_placeholder' => 'Informações adicionais que considere relevantes…',

            'ad_option' => 'Tem algum anúncio identificado?',
            'ad_option_hint' => 'Forneça o máximo de informação para uma proposta mais precisa.',
            'ad_links' => 'Links dos anúncios identificados',
            'ad_links_placeholder' => 'Cole aqui os links dos anúncios (um por linha)',

            'vehicle_legend' => 'O carro que procura',
            'brand' => 'Marca',
            'brand_placeholder' => 'Escolha a marca',
            'model' => 'Modelo',
            'model_placeholder' => 'Escolha o modelo',
            'submodel' => 'Sub-modelo / Versão',
            'submodel_placeholder' => 'ex: Sport Line, M Sport…',
            'fuel' => 'Combustível',
            'year_min' => 'Ano mínimo',
            'year_placeholder' => 'Escolha um ano',
            'km_max' => 'Quilómetros máximo',
            'color' => 'Cor de preferência',
            'color_placeholder' => 'ex: Preto, Branco, Azul…',
            'budget' => 'Budget máximo (€)',
            'budget_placeholder' => 'ex: 23000',
            'gearbox' => 'Caixa',
            'extras' => 'Extras / Equipamento desejado',
            'extras_placeholder' => 'ex: Tecto de abrir, Pack M, Bancos em pele…',

            'retoma_legend' => 'Retoma',
            'retoma_option' => 'Tem uma viatura para retoma?',
            'retoma_notice' => 'Infelizmente, não aceitamos retomas em viaturas que são importadas diretamente para o comprador. Ainda assim, se quiser enviar-nos algumas fotos e informações sobre a sua viatura atual, podemos partilhá-la com a nossa rede de contactos e tentar encontrar um interessado — sem qualquer custo para si.',
            'retoma_brand' => 'Marca',
            'retoma_brand_placeholder' => 'ex: Volkswagen',
            'retoma_model' => 'Modelo',
            'retoma_model_placeholder' => 'ex: Golf',
            'retoma_year' => 'Ano',
            'retoma_km' => 'Quilómetros',
            'retoma_km_placeholder' => 'ex: 85000',
            'retoma_fuel' => 'Combustível',
            'retoma_info' => 'Mais informações',
            'retoma_info_placeholder' => 'Estado geral, extras, danos, revisões recentes…',
            'retoma_photos' => 'Fotos da viatura',
            'retoma_photos_hint' => 'Máx. 10 fotos · JPG, PNG, WEBP · 5 MB por foto',
            'retoma_photos_count_one' => '1 foto selecionada',
            'retoma_photos_count_many' => ':count fotos selecionadas',
            'retoma_photos_remove' => 'Remover :name',
            'retoma_photos_too_big' => ':name: ficheiro demasiado grande (máx. 5 MB)',
            'retoma_photos_too_many' => 'Máximo de 10 fotos permitidas.',

            'payment_type' => 'Tipo de pagamento',
            'estimated_purchase_date' => 'Prazo estimado de compra',

            'data_processing_consent' => 'Li e aceito o tratamento dos meus dados pessoais',
            'newsletter_consent' => 'Quero receber novidades e oportunidades por email',
        ],

        'options' => [
            'buyer_type' => ['particular' => 'Particular', 'empresa' => 'Empresa'],
            'source' => ['Google' => 'Google', 'Facebook' => 'Facebook', 'Instagram' => 'Instagram', 'Amigo' => 'Amigos/Família', 'Olx' => 'OLX / Standvirtual', 'Outro' => 'Outros'],
            'ad_option' => ['sim' => 'Sim, tenho um anúncio em mente', 'nao_sei' => 'Não, mas sei o carro que procuro', 'nao_nao' => 'Não, nem sei o que procuro'],
            'km_max' => ['10000' => '10.000 km', '20000' => '20.000 km', '30000' => '30.000 km', '50000' => '50.000 km', '75000' => '75.000 km', '100000' => '100.000 km', '150000' => '150.000 km', '200000' => '200.000 km', '+200000' => '+ de 200.000 km'],
            'gearbox' => ['indiferente' => 'Indiferente', 'automatica' => 'Automática', 'manual' => 'Manual'],
            'retoma_option' => ['sim' => 'Sim', 'nao' => 'Não'],
            'payment_type' => ['pronto_pagamento' => 'Pronto pagamento', 'financiamento' => 'Financiamento'],
            'estimated_purchase_date' => ['imediato' => 'Imediato (até 30 dias)', '1_3_meses' => '1 a 3 meses', '3_6_meses' => '3 a 6 meses', 'pesquisar' => 'Apenas a pesquisar'],
        ],

        'submit' => 'Enviar pedido',
        'success_title' => 'Pedido enviado com sucesso!',
        'success_text' => 'Entraremos em contacto em breve com a sua proposta personalizada.',
    ],
];
