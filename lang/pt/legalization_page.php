<?php

// Legalização: página de serviço (frontend.legalization). O subtítulo, a descrição e os passos vêm do CMS
// (PageContent da página "legalizacao-automovel"); aqui fica só o texto fixo. Sem prazos, custos nem
// impostos novos: só o que o site já dizia ou formulações genéricas. Frases novas em pedro-review.md (T7).
// O texto da página pública de estado (lang/pt/legalization.php) não é tocado.
return [
    'eyebrow' => 'Legalização de veículos',
    'title' => 'Legalização automóvel',
    'breadcrumb' => 'Legalização automóvel',
    'cta_primary' => 'Pedir proposta',
    'cta_phone' => 'Ligar agora',

    'for_whom' => [
        'title' => 'Para quem é',
        'items' => [
            'Quem tem um carro importado para legalizar em Portugal.',
            'Quem comprou um carro no estrangeiro e quer ajuda com o processo.',
            'Particulares e empresas.',
        ],
    ],

    'includes' => [
        'title' => 'O que inclui',
        'items' => [
            'Inspeção de origem.',
            'Tratamento do ISV, do IPO e do IMT.',
            'Matrícula portuguesa.',
            'Documentação do processo.',
            'Acompanhamento online do estado do processo.',
        ],
    ],

    'steps' => [
        'eyebrow' => 'Passo a passo',
        'title' => 'Passos para legalizar o seu veículo',
    ],

    'faq' => [
        'eyebrow' => 'FAQ',
        'title' => 'Perguntas frequentes',
        'items' => [
            [
                'q' => 'O que inclui o serviço de legalização?',
                'a' => 'Inspeção de origem, tratamento do ISV, do IPO e do IMT, matrícula e documentação do processo.',
            ],
            [
                'q' => 'Como peço uma proposta?',
                'a' => 'Preencha o formulário de pedido. Entramos em contacto em menos de 24 horas com uma proposta personalizada, sem compromisso.',
            ],
            [
                'q' => 'Posso acompanhar o meu processo?',
                'a' => 'Sim. Cada processo de legalização tem uma página própria de acompanhamento, com os passos já concluídos e os documentos recebidos.',
            ],
        ],
    ],

    'cta' => [
        'title' => 'Pronto para legalizar o seu veículo?',
        'text' => 'Receba uma proposta personalizada, sem compromisso.',
    ],

    // Dados estruturados (JSON-LD): mesmo texto que o site já publicava.
    'schema' => [
        'service' => [
            'name' => 'Legalização Automóvel em Portugal',
            'alternate_name' => 'Legalização de carros importados',
            'description' => 'Serviço completo de legalização de veículos importados em Portugal: inspeção de origem, cálculo e pagamento de ISV, IPO, IMT, matrícula e documentação.',
            'service_type' => 'Legalização Automóvel',
            'category' => 'Automóvel',
            'country' => 'Portugal',
            'offer' => 'Serviço de legalização automóvel — peça a sua cotação gratuitamente',
        ],
        'breadcrumb' => 'Legalização Automóvel',
        'howto' => [
            'name' => 'Como legalizar um carro importado em Portugal',
            'description' => 'Passos para legalizar um veículo importado em Portugal: inspeção, ISV, IPO, IMT e matrícula portuguesa.',
        ],
    ],
];
