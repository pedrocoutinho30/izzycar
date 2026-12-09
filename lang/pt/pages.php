<?php

// Páginas soltas do site (Task 13: cotação, linha do tempo, angariadores, newsletter, /brevemente).
// Na Task 15 o texto que estas páginas já tinham passou das views para aqui, palavra por palavra (sem texto
// novo); os rótulos de acessibilidade são os acrescentados na Task 13. PT-PT.
// O manual do angariador (public/manual-angariador) continua na view: é um documento longo com marcação no
// meio das frases (ver IzTranslationCoverageTest::ALLOWED_FILES).
return [
    'timeline' => [
        'title' => 'Izzycar - Linha do Tempo da Cotação',
        'eyebrow' => 'Acompanhamento em Tempo Real',
        'heading' => 'Estado da Sua Importação',
        'subtitle' => 'Acompanhe cada etapa do processo de importação do seu veículo',
        'vehicle' => 'O SEU VEÍCULO',
        'view_quote' => 'Ver Cotação',
        'year_km' => 'Ano / Quilómetros',
        'client' => 'Cliente',
        'quote_date' => 'Data da Cotação',
        'cancelled_title' => 'Processo Cancelado',
        'cancelled_text' => 'O processo de importação foi cancelado. Para mais informações ou esclarecimentos, por favor contacte a nossa equipa.',
        'call' => 'Ligar',
        'email' => 'Email',
        'done' => 'Concluído',
        'pending' => 'Pendente',
        'waiting' => 'Aguarda processamento',
        'progress' => 'Progresso do processo',
        'help_title' => 'Precisa de ajuda?',
        'help_text' => 'A nossa equipa responde a qualquer dúvida sobre o andamento do seu processo.',
    ],

    'expired' => [
        'title' => 'Cotação Expirada',
        'heading' => 'Esta cotação já não está disponível',
        // Com HTML (<strong>): a view escreve-o com {!! !!}. Os 15 dias são os de Proposal::VALIDITY_DAYS.
        'validity' => 'As cotações têm validade de <strong>15 dias</strong> a partir da data de emissão.',
        'quote' => 'A cotação',
        'for' => 'para o',
        'dates' => 'foi criada a :created e expirou a :expired.',
        'what_now' => 'O que posso fazer?',
        'what_now_text' => 'Pode pedir uma nova cotação actualizada ou entrar em contacto connosco directamente para esclarecimentos.',
        'new_quote' => 'Pedir nova cotação',
        'contact' => 'Entrar em contacto',
        'whatsapp_text' => 'Olá, gostaria de pedir mais informações sobre uma cotação expirada.',
        'questions' => 'Tem dúvidas? Contacte-nos por email ou telefone e teremos todo o gosto em ajudar.',
    ],

    'angariador' => [
        'seo_title' => 'Torna-te Angariador Izzycar | Ganha Comissões a Indicar Importações',
        'seo_description' => 'Conhece pessoas interessadas em importar um carro? Torna-te angariador Izzycar: partilha o teu link pessoal e recebe uma comissão por cada negócio fechado. A Izzycar trata de todo o resto.',
        'program' => 'Programa de Angariadores',
        'title' => 'Torna-te Angariador Izzycar',
        'lead' => 'Não precisas de saber nada sobre importação de carros. Só precisas de conhecer pessoas interessadas — nós tratamos de tudo o resto, da pesquisa à entrega chave na mão.',
        'apply' => 'Contactar a Izzycar',
        'see_how' => 'Ver Como Funciona',
        'why' => [
            'eyebrow' => 'Porque Ser Angariador',
            'title' => 'Uma Forma Simples de Ganhar Dinheiro Extra',
            'subtitle' => 'Angarias contactos, a Izzycar fecha o negócio.',
            'items' => [
                ['title' => 'Zero Conhecimento Técnico', 'text' => 'Não precisas de entender de carros, impostos ou importação. A nossa equipa trata de toda a pesquisa, negociação, transporte e legalização.'],
                ['title' => 'O Teu Link Pessoal', 'text' => 'Recebes um código único. Qualquer pessoa que preencha o formulário através do teu link fica associada a ti durante 30 dias.'],
                ['title' => 'Comissão Por Cada Negócio', 'text' => 'Recebes uma comissão fixa por cada proposta convertida em negócio, paga até 48 horas após a entrega do veículo ao cliente.'],
                ['title' => 'Tudo Num Painel', 'text' => 'Acompanhas as tuas leads, o estado de cada proposta e a tua comissão pendente e recebida, tudo num único painel.'],
            ],
        ],
        'how' => [
            'eyebrow' => 'Como Funciona',
            'title' => 'Do Registo à Comissão em 4 Passos',
            'subtitle' => 'Sem burocracia, sem necessidade de dedicação a tempo inteiro.',
            'steps' => [
                ['title' => 'Fala connosco', 'text' => 'Contacta a Izzycar. A nossa equipa avalia o teu perfil e, se avançarmos, cria a tua conta de angariador.'],
                ['title' => 'Recebe o Teu Link', 'text' => 'Depois de aprovado, recebes um código pessoal e um link único para partilhares com quem conheces.'],
                ['title' => 'Partilha e Acompanha', 'text' => 'Envias o teu link a quem tem interesse em importar um carro e acompanhas cada lead e proposta no teu painel.'],
                ['title' => 'Recebe a Tua Comissão', 'text' => 'Quando o negócio se fecha e o carro é entregue, a tua comissão é paga até 48 horas depois.'],
            ],
        ],
        'commission' => [
            'value' => '100€',
            'label' => 'por cada proposta convertida em negócio',
            'note' => 'Valor de referência, gerado automaticamente quando a lead aceita a proposta e pago até 48h após a entrega do veículo.',
        ],
        'panel' => [
            'eyebrow' => 'O Teu Painel',
            'title' => 'Tudo o Que Precisas, Num Só Lugar',
            'subtitle' => 'Sem folhas de cálculo, sem perguntar "em que ponto está a minha lead?".',
            'items' => ['O teu link de angariador', 'Leads Geradas & Convertidas', 'Comissão Pendente & Recebida'],
        ],
        'cta' => [
            'title' => 'Pronto Para Começares a Ganhar?',
            'text' => 'Candidata-te agora — a nossa equipa analisa o teu registo e entra em contacto para ativar a tua conta.',
            'manual' => 'Já Sou Angariador — Ver Manual',
            'has_account' => 'Já tens conta?',
            'login' => 'Iniciar Sessão',
        ],
    ],

    'register' => [
        'title' => 'Candidatura a Angariador - Izzycar',
        'heading' => 'Candidatura a Angariador',
        'lead' => 'Junte-se ao programa de angariadores Izzycar',
        'name' => 'Nome',
        'last_name' => 'Apelido',
        'email' => 'Email',
        'phone' => 'Telemóvel',
        'location' => 'Localização',
        'location_placeholder' => 'ex: Porto',
        'nif' => 'NIF',
        'iban' => 'IBAN',
        'document' => 'Documento de identificação',
        'document_hint' => 'Cartão de cidadão, passaporte ou carta de condução. JPG, PNG ou PDF, até 5 MB cada.',
        'document_privacy' => 'Usamos o documento apenas para confirmar a sua identidade; fica guardado de forma privada e só a administração o consulta.',
        'front' => 'Frente',
        'back' => 'Verso',
        'message' => 'Mensagem',
        'message_placeholder' => 'Fale-nos um pouco sobre si e porque quer ser angariador Izzycar',
        'submit' => 'Enviar Candidatura',
        'how_it_works' => 'Ainda não sabe como funciona?',
        'know_program' => 'Conheça o programa de angariadores',
    ],

    'newsletter' => [
        'back' => 'Voltar ao site',
        'unsubscribe_title' => 'Pedido recebido',
        'unsubscribe_text' => 'Pedido recebido. Vamos tratar do cancelamento.',
        'unsubscribe_redirect' => 'Vai ser redirecionado para o site em 4 segundos.',
    ],

    'coming_soon' => [
        'title' => 'IzzyCar - Compre o seu carro com facilidade e segurança',
        'description' => 'IzzyCar - Compre o seu carro com facilidade e segurança. Rápido, prático e seguro, sem complicações.',
        'heading' => 'Brevemente disponível',
        'text' => 'Estamos a trabalhar para melhorar a sua experiência',
        'soon' => 'Em breve teremos novidades',
        'contacts' => 'CONTACTOS',
        'social' => 'Redes sociais',
        'instagram' => 'Instagram da Izzycar',
        'facebook' => 'Facebook da Izzycar',
    ],
];
