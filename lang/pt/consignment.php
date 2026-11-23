<?php

// Consignação: página de serviço (frontend.consignment) e formulário de avaliação (frontend.consignment-form).
// O subtítulo da página vem do CMS (PageContent da página "consignacao-automovel"); o resto é o texto que a
// página antiga já tinha, encurtado. Sem prazos, custos ou comissões novos. Frases novas em pedro-review.md (T8).
return [
    'page' => [
        'eyebrow' => 'Venda à consignação',
        'title' => 'Venda o seu carro à consignação',
        'breadcrumb' => 'Consignação automóvel',
        'cta_primary' => 'Pedir avaliação',
        'cta_how' => 'Ver como funciona',

        'intro' => [
            'A consignação é uma solução para quem quer vender o carro sem lidar com anúncios, contactos, visitas, negociações ou burocracias.',
            'Continua a ser o proprietário do veículo enquanto tratamos do processo de venda em seu nome.',
        ],

        'for_whom' => [
            'title' => 'Para quem é',
            'items' => [
                'Quem quer vender o carro sem tratar de anúncios, chamadas e visitas.',
                'Quem prefere deixar a negociação e a burocracia a profissionais.',
                'Quem quer continuar a ser o proprietário até à venda.',
            ],
        ],

        'includes' => [
            'title' => 'O que inclui',
            'items' => [
                'Avaliação do veículo e definição do preço.',
                'Anúncio, fotografias e divulgação nos portais automóveis e redes sociais.',
                'Gestão dos contactos, visitas e testes de condução.',
                'Negociação, sempre com a sua autorização.',
                'Tratamento da documentação após a venda.',
            ],
        ],

        'steps' => [
            'eyebrow' => 'Processo',
            'title' => 'Como funciona',
            'items' => [
                ['title' => 'Avaliação do veículo', 'text' => 'Analisamos o estado, o histórico, os quilómetros e o valor de mercado para definir um preço competitivo.'],
                ['title' => 'Contrato de consignação', 'text' => 'É celebrado um acordo onde ficam definidos os termos da venda, o valor pretendido e as condições do serviço.'],
                ['title' => 'Promoção do veículo', 'text' => 'Preparamos o anúncio e as fotografias e divulgamos nos principais portais automóveis e redes sociais.'],
                ['title' => 'Gestão dos interessados', 'text' => 'Recebemos os contactos, esclarecemos dúvidas, agendamos visitas e acompanhamos os testes de condução.'],
                ['title' => 'Negociação e venda', 'text' => 'Conduzimos a negociação para obter o melhor valor possível. Nunca avançamos sem a sua autorização.'],
                ['title' => 'Documentação', 'text' => 'Depois da venda, tratamos da documentação necessária.'],
            ],
        ],

        'cost' => [
            'eyebrow' => 'Custo',
            'title' => 'Quanto custa?',
            'text' => 'O serviço é remunerado apenas quando o veículo é vendido, através de uma comissão acordada previamente. Não há custos iniciais.',
        ],

        'faq' => [
            'eyebrow' => 'FAQ',
            'title' => 'Perguntas frequentes',
            'items' => [
                [
                    'q' => 'Continuo a ser o proprietário do carro?',
                    'a' => 'Sim. Continua a ser o proprietário do veículo enquanto tratamos do processo de venda em seu nome.',
                ],
                [
                    'q' => 'Quanto custa a consignação?',
                    'a' => 'O serviço é remunerado apenas quando o veículo é vendido, através de uma comissão acordada previamente. Não há custos iniciais.',
                ],
                [
                    'q' => 'A venda avança sem a minha autorização?',
                    'a' => 'Não. Nunca avançamos sem a sua autorização: a decisão é sempre sua.',
                ],
                [
                    'q' => 'Como peço uma avaliação?',
                    'a' => 'Preencha o formulário de avaliação com os dados do seu carro. Entramos em contacto em menos de 24 horas com uma cotação sem compromisso.',
                ],
            ],
        ],

        'cta' => [
            'title' => 'Quer vender o seu carro?',
            'text' => 'Peça uma avaliação sem compromisso.',
            'whatsapp' => 'Falar pelo WhatsApp',
        ],
    ],

    // Dados estruturados (JSON-LD): mesmo texto que o site já publicava.
    'schema' => [
        'service' => [
            'name' => 'Venda de Automóvel em Consignação',
            'alternate_name' => 'Consignação automóvel Portugal',
            'description' => 'A Izzycar gere a venda do seu carro em consignação: avaliação, exposição, negociação e formalização — sem stress e com o máximo valor para o seu veículo.',
            'service_type' => 'Consignação Automóvel',
            'category' => 'Automóvel',
            'country' => 'Portugal',
        ],
        'breadcrumb' => 'Consignação Automóvel',
    ],

    // Formulário de avaliação. Rótulos e opções do formulário anterior.
    'form' => [
        'seo_title' => 'Avaliar o meu carro para Consignação | Izzycar',
        'seo_description' => 'Preencha o formulário de avaliação e receba uma cotação de consignação. Tratamos de toda a venda do seu veículo sem custos iniciais.',

        'eyebrow' => 'Consignação',
        'title' => 'Peça uma avaliação do seu veículo',
        'subtitle' => 'Preencha os dados do seu carro e entraremos em contacto em menos de 24 horas com uma cotação sem compromisso.',
        'breadcrumb' => 'Avaliação',
        'label' => 'Pedido de avaliação para consignação',

        'steps' => [
            1 => 'Veículo',
            2 => 'Estado',
            3 => 'Fotografias',
            4 => 'Contacto',
        ],

        'fields' => [
            'brand' => 'Marca',
            'brand_placeholder' => 'ex: BMW, Mercedes, Volkswagen',
            'model' => 'Modelo',
            'model_placeholder' => 'ex: Série 3, Classe C, Golf',
            'version' => 'Versão / Sub-modelo',
            'version_placeholder' => 'ex: 320d xDrive Sport Line',
            'year' => 'Ano',
            'year_placeholder' => 'Escolha o ano',
            'kilometers' => 'Quilómetros (km)',
            'kilometers_placeholder' => 'ex: 85000',
            'plate' => 'Matrícula',
            'plate_placeholder' => 'ex: 00-AA-00',
            'fuel' => 'Combustível',
            'gearbox' => 'Transmissão',
            'power' => 'Potência (cv)',
            'power_placeholder' => 'ex: 150',
            'displacement' => 'Cilindrada (cc)',
            'displacement_placeholder' => 'ex: 1998',
            'color' => 'Cor',
            'color_placeholder' => 'ex: Preto Safira',

            'condition' => 'Estado geral',
            'description' => 'Descrição do estado, extras e histórico',
            'description_hint' => 'Estado geral, manutenções, extras e qualquer informação relevante para a avaliação.',
            'description_placeholder' => 'ex: Revisões em dia na marca, bancos em pele, sem acidentes.',
            'extras_legend' => 'O carro tem',
            'has_service_book' => 'Livrete de revisões completo',
            'has_2nd_key' => 'Segunda chave',
            'has_iuc' => 'IUC pago / em dia',
            'has_inspection' => 'Inspeção periódica válida',

            'photos' => 'Fotografias do veículo',
            'photos_hint' => 'Máx. 10 fotos · JPG, PNG, WEBP · 5 MB por foto',
            'photos_intro' => 'Adicione fotos do seu veículo para uma avaliação mais precisa.',

            'name' => 'Nome completo',
            'name_placeholder' => 'João Silva',
            'phone' => 'Telemóvel',
            'phone_placeholder' => '912 345 678',
            'email' => 'E-mail',
            'email_placeholder' => 'joao@exemplo.pt',
            'location' => 'Localização',
            'location_placeholder' => 'ex: Lisboa, Porto, Coimbra…',
            'price_expectation' => 'Valor esperado pela venda (€)',
            'price_expectation_placeholder' => 'ex: 18500',
            'privacy_consent' => 'Li e aceito o tratamento dos meus dados pessoais para efeitos de resposta a este pedido.',
            'newsletter_consent' => 'Aceito receber comunicações e novidades por e-mail.',
        ],

        'options' => [
            'fuel' => [
                'Gasolina' => 'Gasolina',
                'Diesel' => 'Diesel',
                'Híbrido Plug-in Gasolina' => 'Híbrido Plug-in (Gasolina)',
                'Híbrido Plug-in Diesel' => 'Híbrido Plug-in (Diesel)',
                'Híbrido Suave Gasolina' => 'Híbrido Suave (Gasolina)',
                'Híbrido Suave Diesel' => 'Híbrido Suave (Diesel)',
                'Elétrico' => 'Elétrico',
                'GPL' => 'GPL',
            ],
            'gearbox' => ['Manual' => 'Manual', 'Automática' => 'Automática', 'Semi-automática' => 'Semi-automática'],
            'condition' => [
                'Excelente' => ['label' => 'Excelente', 'hint' => 'Como novo, sem defeitos'],
                'Bom' => ['label' => 'Bom', 'hint' => 'Pequenos sinais de uso'],
                'Razoável' => ['label' => 'Razoável', 'hint' => 'Marcas visíveis, funciona bem'],
                'Para reparação' => ['label' => 'Para reparação', 'hint' => 'Necessita de intervenção'],
            ],
        ],

        'submit' => 'Enviar pedido de avaliação',
        'success_title' => 'Pedido enviado com sucesso!',
        'success_text' => 'Recebemos o seu pedido de avaliação. Entraremos em contacto em breve com uma cotação personalizada.',
    ],
];
