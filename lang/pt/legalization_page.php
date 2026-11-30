<?php

// Legalização: página de serviço (frontend.legalization). O subtítulo, a descrição e os passos vêm do CMS
// (PageContent da página "legalizacao-automovel"); aqui fica só o texto fixo. Sem prazos, custos nem
// impostos novos: só o que o site já dizia ou formulações genéricas. Frases novas em pedro-review.md (T7).
// O texto da página pública de estado (lang/pt/legalization.php) não é tocado.
return [
    'eyebrow' => 'Legalização de veículos',
    'title' => 'Legalização automóvel',
    'breadcrumb' => 'Legalização automóvel',
    // SEO (só quando o CMS não traz título/descrição): o tema que as pessoas pesquisam, e o preço de entrada quando visível.
    'seo_title' => 'Legalização de Carro Importado em Portugal',
    'seo_description' => 'Legalização de carro importado em Portugal: ISV, IMT e matrícula tratados pela Izzycar, com acompanhamento de cada passo do processo.',
    'seo_description_priced' => 'Legalização de carro importado em Portugal desde :price (IVA incluído): ISV, IMT e matrícula tratados pela Izzycar, com acompanhamento do processo.',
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

    // Regimes especiais de ISV (secção #regimes-especiais-isv). Texto informativo e genérico: sem percentagens
    // nem limites, que mudam com o Orçamento do Estado. A confirmação das condições é sempre feita caso a caso.
    'isv_regimes' => [
        'nav' => 'Regimes especiais de ISV',
        'eyebrow' => 'ISV',
        'title' => 'Regimes especiais de ISV',
        'subtitle' => 'Em alguns casos, o Imposto Sobre Veículos (ISV) de um carro importado tem isenção ou redução. Estes são os regimes mais comuns.',
        'items' => [
            [
                'title' => 'Transferência de residência',
                'text' => 'Quem muda a residência normal para Portugal pode ter isenção de ISV no veículo que já possuía, desde que cumpra as condições de propriedade e de utilização previstas na lei.',
            ],
            [
                'title' => 'Pessoas com deficiência',
                'text' => 'Condutores ou passageiros com deficiência com o grau de incapacidade exigido podem ter isenção de ISV, para veículos que cumpram os requisitos definidos.',
            ],
            [
                'title' => 'Famílias numerosas',
                'text' => 'Agregados com o número de dependentes exigido podem ter uma redução do ISV em veículos adequados ao transporte da família.',
            ],
            [
                'title' => 'Elétricos e híbridos plug-in',
                'text' => 'Os veículos 100% elétricos e os híbridos plug-in podem beneficiar de isenção ou redução de ISV, consoante as características do modelo e a lei em vigor.',
            ],
        ],
        'note' => 'Cada regime tem condições próprias e a lei pode mudar. Analisamos o seu caso e dizemos-lhe, antes de avançar, se tem direito.',
        'cta' => 'Pedir análise do meu caso',
        'schema_name' => 'Regimes especiais de ISV na importação de automóveis',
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
                'a' => 'Preencha o formulário de pedido de legalização. Entramos em contacto em menos de 24 horas com uma proposta personalizada, sem compromisso.',
            ],
            [
                'q' => 'Existem regimes especiais de ISV na legalização de um carro importado?',
                'a' => 'Sim. Há isenções e reduções de ISV, por exemplo na transferência de residência para Portugal, para pessoas com deficiência, famílias numerosas e veículos elétricos ou híbridos plug-in. Cada regime tem condições próprias, por isso analisamos o seu caso antes de avançar.',
            ],
            [
                'q' => 'Como sei se tenho direito a isenção ou redução de ISV?',
                'a' => 'Depende da sua situação e do veículo. Envie-nos o pedido de proposta com os dados do carro e do seu caso, e dizemos-lhe se se aplica algum regime especial.',
            ],
            [
                'q' => 'Posso acompanhar o meu processo?',
                'a' => 'Sim. Cada processo de legalização tem uma página própria de acompanhamento, com os passos já concluídos e os documentos recebidos.',
            ],
        ],
    ],

    // Secção de preços (x-iz: cartões Standard e Completa). Os VALORES vêm das definições do backoffice
    // (App\Support\LegalizationPricing) e são partilhados por todos os idiomas; aqui fica só o texto.
    'pricing' => [
        'nav' => 'Ver preços',
        'title' => 'Escolha a solução de legalização ideal para si',
        'subtitle' => 'Preços transparentes, acompanhamento personalizado e todo o processo tratado por profissionais.',
        'recommended' => 'Recomendado',
        'includes_title' => 'Inclui',
        'excludes_title' => 'Não inclui',
        'plans' => [
            'standard' => [
                'name' => 'Legalização Standard',
                'intro' => 'Ideal para quem pretende delegar todo o tratamento administrativo da legalização da sua viatura.',
                'vat_included' => 'IVA incluído',
                'option_price' => ':price IVA incluído',
                'includes' => [
                    'Análise e validação da documentação;',
                    'Preenchimento e submissão da DAV;',
                    'Tratamento do processo de ISV;',
                    'Tratamento do processo junto do IMT, incluindo as taxas oficiais;',
                    'Tratamento do registo automóvel, incluindo as taxas de registo;',
                    'Acompanhamento personalizado durante todo o processo.',
                ],
                'excludes' => [
                    'ISV;',
                    'Inspeção B;',
                    'Chapas de matrícula;',
                    'Despesas extraordinárias.',
                ],
                'cta' => 'Pedir legalização',
            ],
            'completa' => [
                'name' => 'Legalização Completa',
                'intro' => 'Uma solução completa para quem pretende legalizar a sua viatura com um preço definido e sem surpresas nos processos abrangidos.',
                'vat_included' => 'IVA incluído',
                'option_price' => ':price IVA incluído',
                'includes' => [
                    'Tudo o que está incluído na Legalização Standard;',
                    'Custo da inspeção B;',
                    'Chapas de matrícula;',
                    'Acompanhamento até à conclusão do processo.',
                ],
                'excludes' => [
                    'ISV;',
                    'Obtenção do COC, quando necessário;',
                    'Homologações especiais;',
                    'Transporte da viatura;',
                    'Inspeções adicionais ou reinspeções;',
                    'Outras despesas extraordinárias.',
                ],
                'cta' => 'Pedir legalização completa',
            ],
        ],
        'note' => 'Os preços apresentados aplicam-se a veículos ligeiros de passageiros provenientes da União Europeia, em regime normal de legalização, com documentação completa e homologação nacional disponível. O ISV não está incluído. Processos especiais ou despesas adicionais estão sujeitos a orçamento personalizado.',
        'simulator_link' => 'Estime o custo total no simulador de ISV',
        'form' => [
            'legend' => 'Modalidade de serviço',
            'label' => 'Modalidade',
            'placeholder' => 'Ainda não decidi',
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
