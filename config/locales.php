<?php

return [
    // Idiomas ativos no site público. Só pt por agora; os restantes estão preparados.
    //
    // ATENÇÃO: acrescentar um segundo idioma aqui NÃO chega hoje. Falta ainda:
    //  (a) um grupo de rotas `/{locale}` para as rotas públicas em `routes/frontend.php` (o spec §8 diz que
    //      só o grupo PT está registado por agora);
    //  (b) `Locale::resolve()` devolver o idioma por omissão para caminhos públicos sem prefixo (hoje o cookie
    //      ou o Accept-Language podem trocar uma URL sem prefixo para outro idioma, enquanto o canonical diz PT);
    //  (c) o `SetLocale` excluir `/gestao` (backoffice), que tem de ficar sempre em pt;
    //  (d) muitas ligações internas usam `route()` em vez de `localized_route()` e perderiam o prefixo;
    //  (e) ficheiros `lang/<locale>` para todas as áreas (o `IzTranslationCoverageTest` assume `['pt']`).
    'enabled' => ['pt'],

    'default' => 'pt',

    'cookie' => 'iz_locale',

    'available' => [
        'pt' => ['name' => 'Portuguese', 'native_name' => 'Português', 'regional' => 'pt_PT', 'intl' => 'pt_PT'],
        'en' => ['name' => 'English', 'native_name' => 'English', 'regional' => 'en_GB', 'intl' => 'en_GB'],
        'fr' => ['name' => 'French', 'native_name' => 'Français', 'regional' => 'fr_FR', 'intl' => 'fr_FR'],
        'de' => ['name' => 'German', 'native_name' => 'Deutsch', 'regional' => 'de_DE', 'intl' => 'de_DE'],
        'es' => ['name' => 'Spanish', 'native_name' => 'Español', 'regional' => 'es_ES', 'intl' => 'es_ES'],
    ],
];
