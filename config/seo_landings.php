<?php

/*
|--------------------------------------------------------------------------
| Páginas de aterragem de SEO (fase B)
|--------------------------------------------------------------------------
| /importar-carro/{origem} e /importar-carro/marca/{marca} (App\Support\Landings).
| Desligadas por omissão: com a flag desligada as rotas respondem 404, não entram no sitemap
| e nenhuma página liga para elas. Ligar (SEO_LANDINGS_ENABLED=true) só depois de o Pedro
| rever o texto em lang/pt/landings.php.
*/
return [
    'enabled' => (bool) env('SEO_LANDINGS_ENABLED', false),

    // Lista fechada de países de origem (slug do URL). O texto de cada um está em lang/pt/landings.php (origins.<slug>).
    'origins' => ['alemanha', 'franca', 'belgica', 'paises-baixos', 'espanha', 'italia'],

    // Marcas com página mesmo sem stock (slug => nome a mostrar). Uma marca fora desta lista só tem página
    // enquanto tiver viaturas em stock no site (show_online e em_stock). Vazia por omissão: acrescentar só
    // marcas com procura real (decisão do Pedro).
    'brands' => [],

    // Viaturas em stock a partir das quais a página de uma marca é indexável (e entra no sitemap). Abaixo disto
    // a página abre (útil para quem lá chega) mas leva noindex: com uma ou duas viaturas o texto é quase todo
    // igual ao das outras marcas.
    'brand_min_stock' => 3,

    // Segundos de cache do stock por marca (como a listagem pública).
    'cache_ttl' => 600,
];
