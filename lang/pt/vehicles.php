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
        'price_was' => 'Preço anterior',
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

    // Detalhe de viatura (/viaturas/{marca}/{modelo}/{referência}).
    'detail' => [
        // SEO: mesmos textos da página anterior (não mudar sem cuidado: posições no Google).
        'seo' => [
            // Título composto por App\Support\SeoTitle: <nome> <title_tail> | Izzycar (o nome encurta-se, o resto não).
            'title_tail' => 'Usado à Venda',
            'og_title' => ':name | Izzycar',
            'desc_intro' => ':name à venda na Izzycar.',
            'desc_year' => 'Ano :year.',
            'desc_km' => ':km km.',
            'desc_price' => ':price €.',
            'desc_outro' => 'Carros usados de qualidade em Portugal.',
        ],

        'gallery' => [
            'label' => 'Fotografias da viatura',
            'photo_alt' => ':vehicle, fotografia :n',
            'no_photo' => 'Sem fotografias',
            'thumbs' => 'Escolher fotografia',
            'show' => 'Ver fotografia :n',
            'prev' => 'Fotografia anterior',
            'next' => 'Fotografia seguinte',
            'close' => 'Fechar',
            'counter' => ':current / :total',
            'viewer' => 'Fotografias ampliadas',
        ],

        'price' => 'Preço',
        'price_was' => 'Preço anterior',
        'price_now' => 'Preço com desconto',
        'vat' => 'IVA dedutível',

        'facts' => [
            'title' => 'Ficha resumida',
            'year' => 'Ano',
            'km' => 'Quilómetros',
            'km_value' => ':km km',
            'fuel' => 'Combustível',
            'displacement' => 'Cilindrada',
            'displacement_value' => ':value cc',
            'power' => 'Potência',
            'power_value' => ':value cv',
            'gearbox' => 'Transmissão',
            'range' => 'Autonomia',
            'empty' => 'Não indicado',
        ],

        'equipment' => [
            'title' => 'Equipamento e características',
        ],

        'cta' => [
            'contact' => 'Pedir informações',
            'whatsapp' => 'WhatsApp',
            'whatsapp_label' => 'Falar pelo WhatsApp sobre esta viatura',
            // Mensagem pré-preenchida, igual à anterior.
            'whatsapp_message' => 'Olá, gostaria de saber mais informações sobre o veículo :vehicle (:reference) Link: :url',
            'back' => 'Voltar às viaturas',
        ],

        'share' => [
            'title' => 'Partilhar',
            'copy' => 'Copiar link',
            'copied' => 'Link copiado.',
            'native' => 'Partilhar…',
            'whatsapp' => 'Partilhar no WhatsApp',
            'facebook' => 'Partilhar no Facebook',
        ],

        'contact' => [
            'title' => 'Pedir mais informações',
            'text' => 'Resposta em menos de 24 horas.',
            'label' => 'Pedido de informações sobre esta viatura',
            'name' => 'Nome',
            'name_placeholder' => 'O seu nome',
            'phone' => 'Telefone / telemóvel',
            'phone_placeholder' => '9XX XXX XXX',
            'email' => 'Email',
            'email_placeholder' => 'email@exemplo.pt',
            'message' => 'Mensagem',
            'message_placeholder' => 'Olá, gostaria de saber mais sobre este veículo…',
            'submit' => 'Enviar pedido',
            'success_title' => 'Pedido enviado',
        ],

        'related' => [
            'title' => 'Outras viaturas',
            'text' => 'Poderá também gostar',
            'all' => 'Ver todas',
        ],
    ],
];
