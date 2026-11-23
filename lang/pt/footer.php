<?php

// Rodapé do site público (layouts.iz).
return [
    'label' => 'Rodapé',
    'tagline' => 'Importação, legalização e venda de viaturas em Portugal.',
    'services' => 'Serviços',
    'company' => 'Empresa',
    'contact' => 'Contacto',
    'service_links' => [
        ['label' => 'Importação', 'route' => 'frontend.import'],
        ['label' => 'Legalização', 'route' => 'frontend.legalization'],
        ['label' => 'Consignação', 'route' => 'frontend.consignment'],
        ['label' => 'Retomas', 'route' => 'frontend.trade-in'],
        ['label' => 'Venda', 'route' => 'frontend.selling'],
        ['label' => 'Simulador de custos', 'route' => 'frontend.cost-simulator'],
    ],
    'company_links' => [
        ['label' => 'Viaturas', 'route' => 'vehicles.list'],
        ['label' => 'Notícias', 'route' => 'frontend.news'],
        ['label' => 'Ser angariador', 'route' => 'public.angariador.landing'],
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
    'rights' => 'Todos os direitos reservados.',
];
