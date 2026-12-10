<?php

namespace App\Docs;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'QuoteInput',
    required: ['name', 'phone', 'email', 'partner_code', 'buyer_type', 'payment_type', 'estimated_purchase_date', 'data_processing_consent'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Ana Silva', description: 'Customer full name.'),
        new OA\Property(property: 'phone', type: 'string', example: '+351 912 345 679', description: 'Portuguese mobile number (spaces and +351 accepted).'),
        new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'ana@example.com'),
        new OA\Property(property: 'partner_code', type: 'string', maxLength: 100, example: 'ABC123', description: 'Your partner code. Must belong to the partner of the API key, otherwise `403 forbidden`.'),
        new OA\Property(property: 'buyer_type', type: 'string', enum: ['particular', 'empresa'], example: 'particular', description: 'Private individual or company.'),
        new OA\Property(property: 'payment_type', type: 'string', enum: ['pronto_pagamento', 'financiamento'], example: 'pronto_pagamento', description: 'Cash payment or financing.'),
        new OA\Property(property: 'estimated_purchase_date', type: 'string', enum: ['imediato', '1_3_meses', '3_6_meses', 'pesquisar'], example: 'imediato', description: 'Expected purchase timeframe.'),
        new OA\Property(property: 'data_processing_consent', type: 'boolean', example: true, description: 'Must be `true`: the customer accepted the personal data processing terms.'),
        new OA\Property(property: 'newsletter_consent', type: 'boolean', example: false, description: 'Customer accepted the newsletter (optional, defaults to false).'),
        new OA\Property(property: 'message', type: 'string', maxLength: 2000, nullable: true, example: 'Looking for a diesel estate.', description: 'Free-text note from the customer.'),
        new OA\Property(property: 'ad_option', type: 'string', enum: ['sim', 'nao_sei', 'nao_nao'], nullable: true, description: '`sim` = customer has an ad (then `ad_links` is required), `nao_sei` = still looking, `nao_nao` = no.'),
        new OA\Property(property: 'ad_links', type: 'string', maxLength: 5000, nullable: true, description: 'Ad links. Required when `ad_option` is `sim`.'),
        new OA\Property(property: 'brand', type: 'string', maxLength: 100, nullable: true, example: 'Audi'),
        new OA\Property(property: 'model', type: 'string', maxLength: 100, nullable: true, example: 'A4'),
        new OA\Property(property: 'version', type: 'string', maxLength: 100, nullable: true, example: '2.0 TDI'),
        new OA\Property(property: 'fuel', type: 'string', maxLength: 50, nullable: true, example: 'Diesel'),
        new OA\Property(property: 'year_min', type: 'integer', minimum: 1950, nullable: true, example: 2019),
        new OA\Property(property: 'km_max', type: 'string', nullable: true, example: '120000', description: 'Digits only, optionally prefixed with `+` (up to 7 digits).'),
        new OA\Property(property: 'color', type: 'string', maxLength: 100, nullable: true, example: 'Black', description: 'Preferred colour.'),
        new OA\Property(property: 'budget', type: 'string', maxLength: 50, nullable: true, example: '25000'),
        new OA\Property(property: 'gearbox', type: 'string', enum: ['indiferente', 'automatica', 'manual'], nullable: true, description: 'Preferred gearbox (`indiferente` = no preference).'),
        new OA\Property(property: 'extras', type: 'string', maxLength: 2000, nullable: true, example: 'Panoramic roof', description: 'Desired extras.'),
    ],
    type: 'object',
)]
class QuoteSchemas
{
}
