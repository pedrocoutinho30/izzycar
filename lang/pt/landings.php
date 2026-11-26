<?php

// Páginas de aterragem de SEO (fase B): /importar-carro/{origem} e /importar-carro/marca/{marca}.
// Só ficam visíveis com SEO_LANDINGS_ENABLED=true (config/seo_landings.php). Todo o texto está em pedro-review.md
// (secção "SEO B Páginas de aterragem") para revisão antes de ligar a flag.
// Regras: sem prazos, custos, impostos, números nem superlativos; o processo, os passos e o formulário são os que o
// site já descreve (lang/pt/home.php steps, lang/pt/import.php). Os nomes dos documentos de registo estrangeiros e as
// línguas dos anúncios são factos gerais sobre cada país (não vêm do site): confirmar na revisão.
return [
    'search_title' => 'Onde pesquisamos',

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
            'description' => 'Importar carro da Alemanha com a Izzycar: envie o anúncio do AutoScout24 ou do mobile.de, ou diga-nos o que procura, e tratamos de tudo até à matrícula.',
            'lead' => 'Encontrou um carro à venda na Alemanha ou quer que o procuremos por si? Tratamos da compra, do transporte até Portugal e da legalização.',
            'intro' => 'Os anúncios alemães estão em alemão e o carro vem com documentos alemães. Não precisa de lidar com nada disso: falamos com o vendedor, verificamos a viatura antes da compra e tratamos da documentação em Portugal.',
            'search' => 'Na Alemanha, trabalhamos com anúncios de portais como o AutoScout24 e o mobile.de. Se ainda não tem um anúncio, indique no formulário a marca, o modelo e a versão que procura, e fazemos a pesquisa por si.',
            'faq' => [
                ['q' => 'Preciso de falar alemão para comprar o carro?', 'a' => 'Não. O contacto e a negociação com o vendedor alemão fazem parte do serviço de importação.'],
                ['q' => 'Que documentos traz um carro comprado na Alemanha?', 'a' => 'O documento de registo alemão, a Zulassungsbescheinigung, tem duas partes (Teil I e Teil II) e acompanha o carro na venda. A documentação para a matrícula portuguesa é tratada por nós.'],
                ['q' => 'Posso enviar um anúncio do mobile.de?', 'a' => 'Sim. Cole o link no formulário de importação, no campo dos anúncios identificados. Pode enviar vários anúncios, um por linha.'],
            ],
        ],
        'franca' => [
            'h1' => 'Importar carro de França',
            'from' => 'de França',
            'service' => 'Importação de carros de França',
            'description' => 'Importar carro de França com a Izzycar: envie-nos o anúncio francês ou diga-nos o carro que procura e tratamos da compra, do transporte e da legalização.',
            'lead' => 'Viu um carro à venda em França que lhe interessa? Falamos com o vendedor, tratamos da compra e do transporte até Portugal e entregamos o carro pronto a conduzir.',
            'intro' => 'Se o anúncio está em francês, não é preciso traduzi-lo: basta enviar-nos o link. Verificamos a viatura antes da compra e acompanhamos o processo do início ao fim.',
            'search' => 'Em França, pesquisamos em portais de anúncios locais e europeus. Também pode ser o cliente a encontrar o carro: envie-nos os anúncios franceses que lhe interessam e preparamos a proposta a partir deles.',
            'faq' => [
                ['q' => 'O anúncio está em francês. Posso enviá-lo assim?', 'a' => 'Sim. Envie o link tal como está; o contacto e a negociação com o vendedor ficam connosco.'],
                ['q' => 'Que documento de registo tem um carro francês?', 'a' => 'O certificat d’immatriculation, conhecido em França como carte grise. É o documento de registo que o vendedor entrega com o carro.'],
            ],
        ],
        'belgica' => [
            'h1' => 'Importar carro da Bélgica',
            'from' => 'da Bélgica',
            'service' => 'Importação de carros da Bélgica',
            'description' => 'Importar carro da Bélgica com a Izzycar: anúncios em francês ou neerlandês, compra, transporte até Portugal, inspeção e matrícula tratados por nós.',
            'lead' => 'Encontrou um carro à venda na Bélgica ou quer que o procuremos lá? Tratamos da compra, do transporte até Portugal, da inspeção e da matrícula.',
            'intro' => 'Na Bélgica, os anúncios podem estar em francês ou em neerlandês, conforme a região do vendedor. Para si não faz diferença: o contacto com o vendedor belga fica connosco.',
            'search' => 'Pesquisamos em portais de anúncios belgas e europeus. Se já escolheu anúncios, cole os links no formulário; se não, indique o ano mínimo e os quilómetros máximos que aceita e fazemos a pesquisa.',
            'faq' => [
                ['q' => 'O que é o Car-Pass?', 'a' => 'É um documento belga com o registo dos quilómetros de um carro usado, que o vendedor entrega na venda. Ajuda a confirmar que os quilómetros do anúncio batem certo.'],
                ['q' => 'Que documento de registo tem um carro belga?', 'a' => 'O certificado de matrícula belga (certificat d’immatriculation, em francês, ou inschrijvingsbewijs, em neerlandês), que acompanha o carro na venda.'],
            ],
        ],
        'paises-baixos' => [
            'h1' => 'Importar carro dos Países Baixos',
            'from' => 'dos Países Baixos',
            'service' => 'Importação de carros dos Países Baixos',
            'description' => 'Importar carro dos Países Baixos (Holanda) com a Izzycar: envie o anúncio ou diga-nos o que procura e tratamos da compra, do transporte e da matrícula.',
            'lead' => 'Encontrou um carro à venda nos Países Baixos (Holanda)? Falamos com o vendedor e tratamos da compra, do transporte até Portugal e da legalização.',
            'intro' => 'Os anúncios holandeses estão em neerlandês, mas isso não o impede de comprar lá: envie-nos o link, e o contacto com o vendedor e a verificação da viatura ficam a nosso cargo.',
            'search' => 'Nos Países Baixos, pesquisamos em portais de anúncios locais e europeus, a partir do que nos indicar no formulário: marca, modelo, combustível, caixa e os extras que quer no carro.',
            'faq' => [
                ['q' => 'O que é o NAP de um carro holandês?', 'a' => 'É o registo holandês das leituras do conta-quilómetros (Nationale Auto Pas). Vale a pena pedir ao vendedor o resultado do NAP e compará-lo com o que o anúncio indica.'],
                ['q' => 'Que documento de registo tem um carro holandês?', 'a' => 'Chama-se kentekenbewijs. É emitido pelo RDW, a entidade holandesa de registo automóvel, e passa para o comprador com o carro.'],
            ],
        ],
        'espanha' => [
            'h1' => 'Importar carro de Espanha',
            'from' => 'de Espanha',
            'service' => 'Importação de carros de Espanha',
            'description' => 'Importar carro de Espanha com a Izzycar: do contacto com o vendedor espanhol ao transporte e à legalização em Portugal, tratamos do processo por si.',
            'lead' => 'Encontrou um carro à venda em Espanha? Tratamos do contacto com o vendedor, da compra, do transporte até Portugal e da legalização, como em qualquer importação.',
            'intro' => 'Os anúncios espanhóis estão em espanhol e os documentos do carro também. Envie-nos o link do anúncio ou diga-nos o que procura; o resto do processo fica connosco.',
            'search' => 'Em Espanha, pesquisamos em portais de anúncios espanhóis e europeus. No formulário pode indicar o budget máximo e a cor de preferência, além da marca e do modelo, para afinarmos a pesquisa.',
            'faq' => [
                ['q' => 'Que documentos traz um carro comprado em Espanha?', 'a' => 'O permiso de circulación, que é o documento de registo espanhol, e a ficha técnica do veículo (tarjeta de inspección técnica). Ambos seguem com o carro para Portugal.'],
                ['q' => 'Preciso de tratar de alguma coisa em Espanha?', 'a' => 'Não. A compra e o transporte até Portugal fazem parte do serviço; só precisa de nos dizer que carro quer.'],
            ],
        ],
        'italia' => [
            'h1' => 'Importar carro de Itália',
            'from' => 'de Itália',
            'service' => 'Importação de carros de Itália',
            'description' => 'Importar carro de Itália com a Izzycar: envie o anúncio italiano ou peça-nos ajuda para escolher, e tratamos da compra, do transporte e da legalização.',
            'lead' => 'Encontrou um carro à venda em Itália ou quer que o procuremos lá? Falamos com o vendedor e tratamos da compra, do transporte até Portugal e da legalização.',
            'intro' => 'Pode enviar os anúncios italianos tal como os encontrou, sem tradução. Antes da compra, a viatura é verificada; depois, acompanhamos cada etapa até à entrega.',
            'search' => 'Em Itália, procuramos anúncios em portais italianos e europeus. Se já encontrou um carro, envie-nos o link; vários anúncios podem seguir no mesmo pedido.',
            'faq' => [
                ['q' => 'Que documentos traz um carro comprado em Itália?', 'a' => 'A carta di circolazione, que é o documento de registo italiano, e o certificato di proprietà, que identifica o dono. O vendedor italiano entrega-os ao comprador.'],
                ['q' => 'Ainda não sei que carro quero. Podem ajudar a escolher em Itália?', 'a' => 'Sim. Indique no formulário o combustível, a caixa e o budget máximo; procuramos opções que encaixem no pedido e apresentamos uma proposta.'],
            ],
        ],
    ],

    'brand' => [
        'h1' => 'Importar :brand',
        'service' => 'Importação de :brand',
        'description_stock' => 'Importar :brand com a Izzycar: veja as viaturas da marca em stock ou peça uma proposta para importar da Europa o modelo e a versão que procura.',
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
];
