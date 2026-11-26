<?php

// Metadados de SEO do site público. O título de cada página é "<tema> | Izzycar" (o componente iz.seo acrescenta
// title_suffix, sem o duplicar, e encurta temas com mais de 60 caracteres). Os textos de "pages" só entram quando o
// CMS (registo de SEO) e a própria página não trazem valor: chave = nome da rota, com os pontos como níveis
// (frontend.home => pages.frontend.home). Descrições únicas, entre 120 e 160 caracteres. Texto novo em pedro-review.md.
return [
    'site_name' => 'Izzycar',
    'title_suffix' => ' | Izzycar',
    'default_title' => 'Izzycar — Importação Automóvel Portugal',
    'default_description' => 'Importação, legalização e venda de viaturas em Portugal. Acompanhamento completo, do anúncio à matrícula.',

    // Dados estruturados da empresa (bloco AutoDealer do layout, App\Support\StructuredData::organization()).
    // Texto igual ao que estava no partial frontend/partials/iz/jsonld.blade.php; path = caminho em https://izzycar.pt.
    'schema' => [
        'organization' => [
            'description' => 'Izzycar é especialista em importação automóvel chave na mão, venda de carros nacionais e previamente importados preparados para entrega imediata. Ajudamos clientes a trazer carros da Alemanha e outros países para Portugal, cuidando de todo o processo de importação, inspeção e registo.',
            'price_range' => '€€',
            'payment_accepted' => 'Transferência Bancária, Multibanco',
            'country' => 'Portugal',
            'catalog_name' => 'Serviços Izzycar',
            'services' => [
                ['name' => 'Importação de carros da Alemanha', 'description' => 'Serviço completo de importação de veículos da Alemanha, incluindo transporte, inspeção e registo em Portugal.', 'path' => '/importacao'],
                ['name' => 'Importação de carros da Europa', 'description' => 'Serviço de importação automóvel de qualquer país da União Europeia, com acompanhamento total do processo.', 'path' => '/importacao'],
                ['name' => 'Legalização automóvel', 'description' => 'Serviço completo de legalização de veículos importados em Portugal, incluindo ISV, IPO e matrícula.', 'path' => '/legalizacao'],
                ['name' => 'Venda de carros em consignação', 'description' => 'Gerimos a venda do seu carro em consignação, cuidando de todo o processo.', 'path' => '/consignacao'],
                ['name' => 'Simulador de custos de importação', 'description' => 'Calcule gratuitamente os custos de importar o seu carro para Portugal, incluindo ISV e todos os encargos.', 'path' => '/simulador-custos'],
            ],
        ],
    ],

    'pages' => [
        'frontend' => [
            'home' => [
                'title' => 'Importação Automóvel da Alemanha e Europa',
                'description' => 'Importe o seu carro da Alemanha e da Europa chave na mão: pesquisa, transporte, legalização e matrícula tratados pela Izzycar do início ao fim.',
            ],
            'import' => [
                'title' => 'Importar Carro da Alemanha e Europa',
                'description' => 'Importamos o seu carro da Alemanha e da Europa chave na mão: pesquisa, negociação, transporte, ISV e matrícula tratados pela Izzycar. Peça a sua cotação.',
            ],
            'legalization' => [
                'title' => 'Legalização de Carro Importado',
                'description' => 'Legalização de carro importado em Portugal: ISV, IPO e matrícula tratados pela Izzycar, com acompanhamento de cada passo do processo de legalização.',
            ],
            'consignment' => [
                'title' => 'Venda do Seu Carro em Consignação',
                'description' => 'Venda o seu carro à consignação: a Izzycar trata de toda a venda do seu veículo, sem custos iniciais. Preencha o formulário e peça a avaliação do seu carro.',
            ],
            'trade-in' => [
                'title' => 'Vendemos o Seu Carro',
                'description' => 'Vendemos o seu carro: indique a marca, o modelo, o ano, os quilómetros e os extras e escolha vender a um particular ou a um stand ou profissional do setor.',
            ],
            'selling' => [
                'title' => 'Venda de Viaturas',
                'description' => 'Procura o seu próximo carro? Veja as viaturas disponíveis na Izzycar ou fale connosco e saiba como funciona a compra de uma viatura, passo a passo.',
            ],
            'cost-simulator' => [
                'title' => 'Simulador de Custos de Importação',
                'description' => 'Simulador de custos de importação automóvel: calcule o ISV, o transporte e os restantes encargos de trazer o seu carro para Portugal, sem registo.',
                'result' => [
                    'title' => 'Resultado do Simulador de Custos',
                    'description' => 'Veja a estimativa dos custos de importação do seu carro para Portugal, com o ISV, o transporte e os restantes encargos calculados no simulador.',
                ],
            ],
            'news' => [
                'title' => 'Notícias e Guias de Importação Automóvel',
                'description' => 'Notícias, guias e análises sobre importação e legalização de carros, ISV e o mercado automóvel em Portugal. Leia os artigos do blog da Izzycar.',
            ],
            'news-details' => [
                'title' => 'Notícias Izzycar',
                'description' => 'Leia este artigo da Izzycar sobre importação automóvel, ISV e o mercado de carros em Portugal e veja as restantes notícias e guias do nosso blog.',
            ],
            'form-import' => [
                'title' => 'Pedido de Cotação de Importação',
                'description' => 'Peça a sua cotação de importação automóvel: indique o carro que procura e a Izzycar responde com uma proposta chave na mão, sem compromisso.',
            ],
            'privacy' => [
                'title' => 'Política de Privacidade',
                'description' => 'Política de privacidade da Izzycar: saiba que dados pessoais recolhemos, para que os usamos e como pode exercer os seus direitos de proteção de dados.',
            ],
            'terms' => [
                'title' => 'Termos e Condições',
                'description' => 'Termos e condições de utilização do site e dos serviços da Izzycar: leia o que deve saber antes de pedir uma cotação ou de comprar uma viatura.',
            ],
            'coming-soon' => [
                'title' => 'Brevemente disponível',
                'description' => 'O site da Izzycar está a ser melhorado para lhe oferecer uma experiência mais simples na compra, importação e legalização do seu carro. Volte em breve.',
            ],
        ],
        'vehicles' => [
            'list' => [
                'title' => 'Viaturas Disponíveis',
                'description' => 'Consulte as viaturas disponíveis na Izzycar, com fotografias, preço e características de cada carro, e escolha o seu próximo carro em Portugal.',
            ],
        ],
        'consignment' => [
            'evaluation' => [
                'title' => 'Avaliação de Carro para Consignação',
                'description' => 'Peça a avaliação do seu carro para consignação: preencha o formulário e a Izzycar apresenta uma cotação para tratar da venda do seu veículo.',
            ],
        ],
        'public' => [
            'angariador' => [
                'landing' => [
                    'title' => 'Torna-te Angariador',
                    'description' => 'Conheces quem queira importar um carro? Torna-te angariador Izzycar, partilha o teu link e recebe uma comissão por cada negócio fechado, sem saberes de carros.',
                ],
                'register' => [
                    'title' => 'Candidatura a Angariador',
                    'description' => 'Candidate-se ao programa de angariadores da Izzycar: preencha o formulário, aguarde a validação da equipa e receba o seu link pessoal de partilha.',
                ],
            ],
            'manual' => [
                'angariador' => [
                    'title' => 'Manual do Angariador',
                    'description' => 'Guia do programa de angariadores Izzycar: como apresentar o serviço, como funciona o teu link pessoal e como e quando recebes a tua comissão.',
                ],
            ],
        ],
    ],
];
