<?php

// Notícias públicas (/noticias e /noticias/{slug}).
return [
    // JSON-LD: mesmos textos e URLs das páginas anteriores (não mudar sem cuidado).
    'seo' => [
        'breadcrumb_home' => 'Início',
        'breadcrumb_list' => 'Guias & Notícias',
        'blog_name' => 'Blog Izzycar — Importação Automóvel',
        'blog_description' => 'Guias, análises e notícias sobre importação automóvel, ISV e mercado de carros em Portugal.',
        'item_list_name' => 'Artigos Izzycar — Importação Automóvel',
        'title_suffix' => 'Izzycar',
    ],

    'list' => [
        'breadcrumb' => 'Guias & Notícias',
        'eyebrow' => 'Guias e notícias',
        'title' => 'Tudo sobre o mercado automóvel',
        'intro' => 'Guias práticos, análises de ISV e as últimas novidades do mercado automóvel europeu.',
        'articles' => 'Artigos',
        'empty' => 'Ainda não há artigos publicados.',
    ],

    'card' => [
        'read' => 'Ler artigo',
        'read_time' => '{1}:count min de leitura|[2,*]:count min de leitura',
    ],

    'article' => [
        'back' => 'Todas as notícias',
        'all' => 'Ver todos os artigos',
        'gallery' => 'Galeria',
        'gallery_alt' => ':title, fotografia :n',
        'summary' => 'Em resumo',
        'recent' => 'Artigos recentes',
        'share' => 'Partilhar',
        'vehicles' => ['eyebrow' => 'Viaturas', 'title' => 'Viaturas disponíveis', 'all' => 'Ver todas as viaturas'],
        'services' => ['eyebrow' => 'Serviços', 'title' => 'Como podemos ajudar'],
        'share_whatsapp' => 'Partilhar no WhatsApp',
        'share_facebook' => 'Partilhar no Facebook',
        'share_copy' => 'Copiar link',
        'share_copied' => 'Link copiado.',
        'opens_new_tab' => '(abre num novo separador)',
    ],

    'cta' => [
        'title' => 'Simule os custos',
        'text' => 'Calcule ISV, transporte e todos os encargos da sua importação — grátis.',
        'simulator' => 'Usar o simulador',
        'quote' => 'Pedir cotação grátis',
    ],
];
