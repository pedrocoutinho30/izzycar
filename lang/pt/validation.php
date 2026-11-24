<?php

// Tradução parcial: as restantes mensagens de validação caem no fallback (lang/en).
// Aqui ficam as da política de palavras-passe (Password::defaults()) e as que ela usa,
// e as das regras dos formulários públicos (importação, avaliação de consignação, retomas), que sem
// tradução apareciam ao visitante como a chave crua ("validation.accepted").
return [
    'accepted' => 'Tem de aceitar :attribute.',
    'array' => 'O campo :attribute não é válido.',
    'boolean' => 'O campo :attribute não é válido.',
    'email' => 'Indique um email válido.',
    'image' => 'O ficheiro tem de ser uma imagem.',
    'in' => 'Escolha uma opção válida para :attribute.',
    'integer' => 'O campo :attribute tem de ser um número inteiro.',
    'max' => [
        'array' => 'O campo :attribute pode ter no máximo :max elementos.',
        'file' => 'Cada ficheiro pode ter no máximo :max KB.',
        'numeric' => 'O campo :attribute não pode ser superior a :max.',
        'string' => 'O campo :attribute pode ter no máximo :max caracteres.',
    ],
    'mimes' => 'O ficheiro tem de ser do tipo: :values.',
    'regex' => 'O formato de :attribute não é válido.',
    'required_if' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute não é válido.',
    'confirmed' => 'A confirmação de :attribute não coincide.',
    'min' => [
        'numeric' => 'O campo :attribute não pode ser inferior a :min.',
        'string' => ':Attribute tem de ter pelo menos :min caracteres.',
    ],
    'password' => [
        'letters' => ':Attribute tem de conter pelo menos uma letra.',
        'mixed' => ':Attribute tem de conter pelo menos uma letra maiúscula e uma minúscula.',
        'numbers' => ':Attribute tem de conter pelo menos um número.',
        'symbols' => ':Attribute tem de conter pelo menos um símbolo.',
        'uncompromised' => 'Este valor de :attribute apareceu numa fuga de dados. Escolha outra password.',
    ],
    'required' => 'O campo :attribute é obrigatório.',
    'required_with' => 'O campo :attribute é obrigatório quando :values está preenchido.',
    'same' => ':Attribute e :other têm de ser iguais.',
    'attributes' => [
        'password' => 'a password',
        'new_password' => 'a nova password',
        'password_confirmation' => 'a confirmação da password',
        // Formulário de importação
        'name' => 'nome',
        'phone' => 'telemóvel',
        'buyer_type' => 'particular ou empresa',
        'payment_type' => 'tipo de pagamento',
        'estimated_purchase_date' => 'prazo estimado de compra',
        'data_processing_consent' => 'o tratamento dos dados pessoais',
        'ad_option' => 'anúncio identificado',
        'ad_links' => 'links dos anúncios',
        'retoma_option' => 'retoma',
        'retoma_brand' => 'marca da retoma',
        'retoma_model' => 'modelo da retoma',
        'retoma_year' => 'ano da retoma',
        'retoma_km' => 'quilómetros da retoma',
        'retoma_fuel' => 'combustível da retoma',
        'retoma_photos' => 'fotos da viatura',
        'year_min' => 'ano mínimo',
        'km_max' => 'quilómetros máximo',
        'gearbox' => 'caixa',
        // Avaliação de consignação e retomas (nomes neutros, partilhados com outros formulários)
        'brand' => 'marca',
        'model' => 'modelo',
        'year' => 'ano',
        'fuel' => 'combustível',
        'km' => 'quilómetros',
        'kilometers' => 'quilómetros',
        'plate' => 'matrícula',
        'condition' => 'estado geral',
        'body_type' => 'tipo de carroçaria',
        'sale_type' => 'tipo de venda',
        'privacy_consent' => 'o tratamento dos dados pessoais',
    ],
    'custom' => [
        // Consentimento obrigatório (required|accepted): a mesma frase do "accepted".
        'privacy_consent' => ['required' => 'Tem de aceitar o tratamento dos dados pessoais.'],
        // Fotos da retoma (array de ficheiros): o `max` genérico de arrays é neutro, aqui fala em ficheiros.
        // A chave `retoma_photos.*` (tamanho de cada ficheiro) é outro atributo e não é afetada.
        'retoma_photos' => ['max' => 'Pode enviar no máximo :max ficheiros.'],
    ],
];
