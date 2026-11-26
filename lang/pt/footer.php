<?php

// Rodapé do site público (layouts.iz).
return [
    'label' => 'Rodapé',
    'tagline' => 'Importação, legalização e venda de viaturas em Portugal.',
    'services' => 'Serviços',
    'company' => 'Informação',
    'contact' => 'Contacto',
    'service_links' => [
        ['label' => 'Viaturas', 'route' => 'vehicles.list'],
        ['label' => 'Importação', 'route' => 'frontend.import'],
        ['label' => 'Legalização', 'route' => 'frontend.legalization'],
        ['label' => 'Simulador de custos', 'route' => 'frontend.cost-simulator'],
    ],
    'company_links' => [
        ['label' => 'Notícias', 'route' => 'frontend.news'],
        ['label' => 'Política de privacidade', 'route' => 'frontend.privacy'],
        ['label' => 'Termos e condições', 'route' => 'frontend.terms'],
    ],
    'cookies' => 'Preferências de cookies',
    'complaints' => 'Livro de Reclamações',
    'complaints_url' => 'https://www.livroreclamacoes.pt/',
    'whatsapp' => 'WhatsApp',
    'social_label' => 'Redes sociais',
    'facebook' => 'Facebook',
    'instagram' => 'Instagram',
    // Newsletter (mesmo endpoint e textos do rodapé antigo; a confirmação é feita por email).
    'newsletter' => [
        'title' => 'Newsletter',
        'text' => 'Receba ofertas e novidades do mercado automóvel europeu.',
        'label' => 'O seu email',
        'submit' => 'Subscrever',
        'success' => 'Subscrito! Obrigado.',
        'error' => 'Erro. Tente novamente.',
    ],
    'rights' => 'Todos os direitos reservados.',
];
