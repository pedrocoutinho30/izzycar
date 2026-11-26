<?php

// Páginas de aterragem de SEO (fase B): /importar-carro/{origem} e /importar-carro/marca/{marca}.
// Só ficam visíveis com SEO_LANDINGS_ENABLED=true (config/seo_landings.php). Todo o texto está em pedro-review.md
// (secção "SEO B Páginas de aterragem") para revisão antes de ligar a flag.
// Regras: sem prazos, custos, impostos, números, superlativos nem nomes de portais; o processo, os passos e o formulário
// são os que o site já descreve (lang/pt/home.php steps, lang/pt/import.php). Nada de factos sobre os países (documentos,
// registos, mercados) que o site não afirme: esse conteúdo próprio de cada país ou marca tem de vir do Pedro.
return [
    'search_title' => 'Com ou sem anúncio',
    // Igual em todas as páginas de país (import.page.for_whom, home.steps 2 e o campo de links do formulário).
    'search' => 'Se ainda não tem um anúncio, diga-nos o que procura e fazemos a pesquisa por si. Se já tem, cole os links no formulário de importação, um por linha.',

    // Ligações a partir das páginas de serviço e da listagem (só com a flag ligada).
    'links' => [
        'origins_title' => 'Importar por país de origem',
        'brands_title' => 'Importar por marca',
    ],

    'cost_faq' => [
        'q' => 'Como sei quanto custa importar um carro :from?',
        'a' => 'Use o simulador de custos para ter uma estimativa e peça uma proposta: os custos vêm explicados antes de decidir avançar.',
    ],

    'origins' => [
        'alemanha' => [
            'h1' => 'Importar carro da Alemanha',
            'from' => 'da Alemanha',
            'service' => 'Importação de carros da Alemanha',
            'description' => 'Importar carro da Alemanha com a Izzycar: envie-nos o anúncio alemão ou diga-nos o que procura, e tratamos da compra, do transporte e de tudo até à matrícula.',
            'lead' => 'Encontrou um carro à venda na Alemanha ou quer que o procuremos por si? Tratamos da compra, do transporte até Portugal e da legalização.',
            'intro' => 'Os anúncios alemães costumam estar em alemão. Não precisa de lidar com isso: falamos com o vendedor, verificamos a viatura antes da compra e tratamos da documentação em Portugal.',
            'faq' => [
                ['q' => 'Preciso de falar alemão para comprar o carro?', 'a' => 'Não. O contacto e a negociação com o vendedor alemão fazem parte do serviço de importação.'],
            ],
        ],
        'franca' => [
            'h1' => 'Importar carro de França',
            'from' => 'de França',
            'service' => 'Importação de carros de França',
            'description' => 'Importar carro de França com a Izzycar: envie-nos o anúncio francês ou diga-nos o carro que procura e tratamos da compra, do transporte e da legalização.',
            'lead' => 'Viu um carro à venda em França que lhe interessa? Falamos com o vendedor, tratamos da compra e do transporte até Portugal e entregamos o carro pronto a conduzir.',
            'intro' => 'Se o anúncio está em francês, não é preciso traduzi-lo: basta enviar-nos o link. Verificamos a viatura antes da compra e acompanhamos o processo do início ao fim.',
            'faq' => [
                ['q' => 'O anúncio está em francês. Posso enviá-lo assim?', 'a' => 'Sim. Envie o link tal como está; o contacto e a negociação com o vendedor ficam connosco.'],
            ],
        ],
        'belgica' => [
            'h1' => 'Importar carro da Bélgica',
            'from' => 'da Bélgica',
            'service' => 'Importação de carros da Bélgica',
            'description' => 'Importar carro da Bélgica com a Izzycar: anúncios que podem estar em francês ou neerlandês, compra, transporte, inspeção e matrícula tratados por nós.',
            'lead' => 'Encontrou um carro à venda na Bélgica ou quer que o procuremos lá? Tratamos da compra, do transporte até Portugal, da inspeção e da matrícula.',
            'intro' => 'Na Bélgica, os anúncios podem estar em francês ou em neerlandês. Para si não faz diferença: o contacto com o vendedor belga fica connosco.',
            'faq' => [
                ['q' => 'Os anúncios belgas podem estar em francês ou neerlandês. Isso é um problema?', 'a' => 'Não. O contacto e a negociação com o vendedor fazem parte do serviço de importação.'],
            ],
        ],
        'paises-baixos' => [
            'h1' => 'Importar carro dos Países Baixos',
            'from' => 'dos Países Baixos',
            'service' => 'Importação de carros dos Países Baixos',
            'description' => 'Importar carro dos Países Baixos (Holanda) com a Izzycar: envie o anúncio ou diga-nos o que procura e tratamos da compra, do transporte e da matrícula.',
            'lead' => 'Encontrou um carro à venda nos Países Baixos (Holanda)? Falamos com o vendedor e tratamos da compra, do transporte até Portugal e da legalização.',
            'intro' => 'Os anúncios holandeses costumam estar em neerlandês, mas isso não o impede de comprar lá: envie-nos o link, e o contacto com o vendedor e a verificação da viatura ficam a nosso cargo.',
            'faq' => [
                ['q' => 'Preciso de falar neerlandês para comprar o carro?', 'a' => 'Não. O contacto e a negociação com o vendedor holandês fazem parte do serviço de importação.'],
            ],
        ],
        'espanha' => [
            'h1' => 'Importar carro de Espanha',
            'from' => 'de Espanha',
            'service' => 'Importação de carros de Espanha',
            'description' => 'Importar carro de Espanha com a Izzycar: do contacto com o vendedor espanhol ao transporte e à legalização em Portugal, tratamos do processo por si.',
            'lead' => 'Encontrou um carro à venda em Espanha? Tratamos do contacto com o vendedor, da compra, do transporte até Portugal e da legalização, como em qualquer importação.',
            'intro' => 'Os anúncios espanhóis costumam estar em espanhol. Envie-nos o link do anúncio ou diga-nos o que procura; o resto do processo fica connosco.',
            'faq' => [
                ['q' => 'Preciso de tratar de alguma coisa em Espanha?', 'a' => 'A compra e o transporte até Portugal fazem parte do serviço de importação.'],
            ],
        ],
        'italia' => [
            'h1' => 'Importar carro de Itália',
            'from' => 'de Itália',
            'service' => 'Importação de carros de Itália',
            'description' => 'Importar carro de Itália com a Izzycar: envie o anúncio italiano ou peça-nos ajuda para escolher, e tratamos da compra, do transporte e da legalização.',
            'lead' => 'Encontrou um carro à venda em Itália ou quer que o procuremos lá? Falamos com o vendedor e tratamos da compra, do transporte até Portugal e da legalização.',
            'intro' => 'Pode enviar os anúncios italianos tal como os encontrou, sem tradução. Antes da compra, a viatura é verificada; depois, acompanhamos cada etapa até à entrega.',
            'faq' => [
                ['q' => 'Ainda não sei que carro quero. Podem ajudar a escolher em Itália?', 'a' => 'Sim. Indique no formulário o combustível, a caixa e o budget máximo; procuramos opções que encaixem no pedido e apresentamos uma proposta.'],
            ],
        ],
    ],

    'brand' => [
        'h1' => 'Importar :brand',
        'service' => 'Importação de :brand',
        'description_stock' => 'Importar :brand com a Izzycar: veja as viaturas da marca em stock ou peça-nos uma proposta para importar da Europa o modelo e a versão que procura.',
        'description_empty' => 'Importar :brand com a Izzycar: diga-nos o modelo, a versão e o orçamento e tratamos da pesquisa na Europa, da compra, do transporte e da legalização.',
        'lead_stock' => 'Veja as viaturas :brand que temos em stock ou peça-nos uma proposta para importar da Europa o :brand que procura.',
        'lead_empty' => 'Peça-nos uma proposta para importar da Europa o :brand que procura: tratamos da pesquisa, da compra, do transporte e da legalização.',
        'stock_title' => 'Viaturas :brand disponíveis agora',
        'all_link' => 'Ver todas as viaturas :brand',
        'empty' => 'Sem viaturas :brand disponíveis de momento.',
        'empty_text' => 'Podemos procurar o :brand que quer na Europa e tratar da importação por si.',
        'models_title' => 'Modelos :brand em stock',
        'faq' => [
            ['q' => 'Posso pedir a importação de um :brand que não está em stock?', 'a' => 'Sim. No formulário de importação, diga-nos o modelo, a versão e o orçamento, ou cole os links dos anúncios que já encontrou.'],
            ['q' => 'Como sei quanto custa importar um :brand?', 'a' => 'Use o simulador de custos para ter uma estimativa. Na proposta, os custos vêm explicados antes de decidir avançar.'],
        ],
    ],

    // Texto próprio por marca (slug => ['intro' => '…']), a fornecer pelo Pedro. Vazio por omissão.
    'brands' => [],
];
