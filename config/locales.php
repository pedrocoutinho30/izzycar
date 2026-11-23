<?php

return [
    // Idiomas ativos no site público. Só pt por agora; os restantes estão preparados.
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
