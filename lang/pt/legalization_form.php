<?php

// Formulário público de pedido de legalização (/formulario-legalizacao). Texto novo, a rever pelo Pedro.
return [
    'seo_title' => 'Pedido de legalização automóvel',
    'seo_description' => 'Peça a legalização do seu carro importado: indique os dados do veículo e do processo e a nossa equipa responde com uma proposta, sem compromisso.',
    'breadcrumb' => 'Pedido de legalização',
    'eyebrow' => 'Legalização',
    'title' => 'Pedido de legalização',
    'subtitle' => 'Preencha os dados do veículo e da situação em que se encontra. Respondemos com uma proposta personalizada, sem compromisso.',
    'label' => 'Formulário de pedido de legalização',
    'submit' => 'Enviar pedido',

    'success_title' => 'Pedido recebido!',
    'success_text' => 'Recebemos o seu pedido de legalização. A nossa equipa vai analisá-lo e entrar em contacto consigo em breve.',
    'success_ref' => 'Referência do pedido: :ref',
    'success_back' => 'Voltar à legalização',

    'groups' => [
        'contact' => 'Os seus dados',
        'vehicle' => 'O veículo',
        'situation' => 'A situação do processo',
        'extra' => 'Documentação e observações',
    ],

    'fields' => [
        'name' => 'Nome',
        'name_placeholder' => 'O seu nome completo',
        'email' => 'Email',
        'email_placeholder' => 'nome@exemplo.pt',
        'phone' => 'Telefone',
        'phone_placeholder' => '912 345 678',
        'brand' => 'Marca',
        'brand_placeholder' => 'Ex.: BMW',
        'model' => 'Modelo',
        'model_placeholder' => 'Ex.: Série 3',
        'first_registration_date' => 'Data da primeira matrícula',
        'first_registration_hint' => 'Consta do certificado de matrícula original ou do COC.',
        'origin_country' => 'País de origem',
        'origin_country_hint' => 'Selecione o país de origem do veículo.',
        'origin_country_placeholder' => 'Ex.: Alemanha',
        'fuel' => 'Tipo de combustível',
        'in_portugal' => 'O veículo já se encontra em Portugal?',
        'entry_date' => 'Data de entrada em Portugal',
        'entry_date_hint' => 'A data aproximada serve para o cálculo dos prazos.',
        'has_coc' => 'Possui COC?',
        'has_coc_hint' => 'O COC é o certificado de conformidade europeu do veículo.',
        'inspection_done' => 'Já realizou a IPO para atribuição de matrícula?',
        'isv_regime' => 'Pretende beneficiar de algum regime especial de ISV?',
        'isv_regime_hint' => 'Por exemplo, transferência de residência, deficiência, família numerosa ou elétrico.',
        'documents' => 'Anexar documentação',
        'documents_hint' => 'Opcional. PDF ou imagem (JPG, PNG, WEBP), até 10 ficheiros de 8 MB. Por exemplo, o COC ou o certificado de matrícula.',
        'message' => 'Observações adicionais',
        'message_placeholder' => 'Algo mais que devamos saber sobre o veículo ou o processo?',
        'consent' => 'Aceito que a Izzycar trate os meus dados para responder a este pedido.',
    ],

    'options' => [
        'yes_no' => ['sim' => 'Sim', 'nao' => 'Não'],
        'yes_no_unknown' => ['sim' => 'Sim', 'nao' => 'Não', 'nao_sei' => 'Não sei'],
        'isv_regime' => [
            'nao' => 'Não',
            'nao_sei' => 'Não sei',
            'transferencia_residencia' => 'Transferência de residência',
            'deficiencia' => 'Pessoa com deficiência',
            'familia_numerosa' => 'Família numerosa',
            'eletrico_hibrido' => 'Elétrico ou híbrido plug-in',
            'outro' => 'Outro',
        ],
    ],

    'errors' => [
        'phone' => 'Indique um telefone válido, com 9 a 15 dígitos.',
        'documents_type' => 'Os anexos têm de ser PDF ou imagem (JPG, PNG ou WEBP).',
        'documents_size' => 'Cada anexo pode ter no máximo 8 MB.',
        'documents_max' => 'Pode anexar no máximo 10 ficheiros.',
    ],

    'schema' => [
        'name' => 'Pedido de legalização automóvel',
        'description' => 'Formulário para pedir a legalização de um carro importado em Portugal.',
    ],
];
