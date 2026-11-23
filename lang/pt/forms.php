<?php

// Textos comuns aos formulários públicos (PT-PT). Os nomes dos campos e as validações não mudam:
// isto é só o que o visitante lê. As mensagens de validação vêm do servidor (validation.php ou controller).
return [
    'required_note' => 'Todos os campos são obrigatórios, exceto os indicados como opcionais.',
    'select' => 'Escolha uma opção',

    'fuel' => [
        'gasolina' => 'Gasolina',
        'diesel' => 'Diesel',
        'hibrido_plugin_gasolina' => 'Híbrido Plug-in / Gasolina',
        'hibrido_plugin_diesel' => 'Híbrido Plug-in / Diesel',
        'eletrico' => 'Elétrico',
    ],

    'status' => [
        'sending' => 'A enviar…',
        'error' => 'Ocorreu um erro. Por favor tente novamente.',
        'too_many' => 'Enviou demasiados pedidos seguidos. Aguarde um minuto e tente novamente.',
        'check_fields' => 'Reveja os campos assinalados.',
    ],

    'privacy' => 'Os seus dados são tratados de forma confidencial.',
];
