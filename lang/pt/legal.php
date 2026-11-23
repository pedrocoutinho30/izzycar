<?php

// Microtexto de interface das páginas legais (Task 14). O texto jurídico NÃO está aqui: vive nas views
// frontend/privacy.blade.php e frontend/terms.blade.php, tal como estava. PT-PT.
return [
    // Descrição que as duas páginas já emitiam (meta description do layout anterior).
    'seo_description' => 'Izzycar: importação automóvel da Alemanha e Europa chave na mão. ISV, transporte, matrícula — tudo incluído. Peça já a sua cotação gratuita.',

    'updated_label' => 'Última atualização:',
    'sections_count' => ':count secções',
    'toc_title' => 'Índice',

    'privacy' => [
        'title' => 'Política de Privacidade',
        'eyebrow' => 'Proteção de Dados · RGPD',
        'subtitle' => 'Transparência e respeito pelos seus dados pessoais',
        'updated' => 'Junho de 2026',
        'other_link' => 'Termos e Condições',
        'sections' => [
            'responsavel' => 'Responsável pelo tratamento',
            'dados' => 'Dados recolhidos',
            'base-juridica' => 'Base jurídica',
            'finalidade' => 'Finalidade do tratamento',
            'conservacao' => 'Conservação dos dados',
            'partilha' => 'Partilha de dados',
            'direitos' => 'Os seus direitos',
            'cookies' => 'Cookies',
            'transferencias' => 'Transferências internacionais',
            'alteracoes' => 'Alterações a esta Política',
        ],
    ],

    'terms' => [
        'title' => 'Termos e Condições',
        'eyebrow' => 'Termos de Utilização',
        'subtitle' => 'Regras e condições de utilização dos nossos serviços e website',
        'updated' => 'Junho de 2026',
        'other_link' => 'Política de Privacidade',
        'sections' => [
            'ambito' => 'Âmbito e identificação',
            'servicos' => 'Serviços prestados',
            'utilizacao' => 'Utilização do website',
            'precos' => 'Informação e preços',
            'propriedade' => 'Propriedade intelectual',
            'responsabilidade' => 'Responsabilidade',
            'privacidade' => 'Privacidade e dados pessoais',
            'cookies' => 'Cookies',
            'links' => 'Links externos',
            'lei' => 'Lei aplicável e litígios',
            'contacto' => 'Contactos',
        ],
    ],
];
