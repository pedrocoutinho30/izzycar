<?php

namespace App\Docs;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'IzzyCar Partner API',
    description: "REST API for IzzyCar partners: ISV calculation, import cost simulation and import quote requests.\n\n"
        . "**Authentication:** send your API key as `Authorization: Bearer <key>`. Keys are issued per site and linked to one partner; ask IzzyCar for yours.\n\n"
        . "**Errors:** every error uses the same shape, `{\"error\": {\"code\", \"message\", \"details\"?}}`. `details` is only present on `validation_failed` (field → list of messages).\n\n"
        . "**Rate limits:** 60 requests/minute per key (20/minute on `POST /quotes`). Exceeding them returns `429` with a `Retry-After` header.",
)]
#[OA\Server(url: '/api/v1', description: 'Partner API v1')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', description: 'API key issued by IzzyCar (starts with `izzy_`).')]
#[OA\Schema(
    schema: 'Error',
    required: ['error'],
    properties: [new OA\Property(property: 'error', required: ['code', 'message'], properties: [
        new OA\Property(property: 'code', type: 'string', enum: ['unauthenticated', 'forbidden', 'not_found', 'method_not_allowed', 'validation_failed', 'too_many_requests', 'server_error'], example: 'validation_failed'),
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(property: 'details', type: 'object', nullable: true, description: 'Only on `validation_failed`: field name → list of messages.', example: ['email' => ['The email field is required.']], additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string'))),
    ], type: 'object')],
    type: 'object',
)]
#[OA\Response(response: 'Unauthenticated', description: 'Missing, invalid or revoked API key.', content: new OA\JsonContent(ref: '#/components/schemas/Error', example: ['error' => ['code' => 'unauthenticated', 'message' => 'Invalid or missing API key.']]))]
#[OA\Response(response: 'Forbidden', description: 'The action is not allowed for this key.', content: new OA\JsonContent(ref: '#/components/schemas/Error', example: ['error' => ['code' => 'forbidden', 'message' => 'The partner_code does not match the partner of this API key.']]))]
#[OA\Response(response: 'ValidationFailed', description: 'Invalid or missing fields. `details` lists the messages per field.', content: new OA\JsonContent(ref: '#/components/schemas/Error', example: ['error' => ['code' => 'validation_failed', 'message' => 'The given data was invalid.', 'details' => ['email' => ['The email field is required.']]]]))]
#[OA\Response(response: 'TooManyRequests', description: 'Rate limit exceeded.', headers: [new OA\Header(header: 'Retry-After', description: 'Seconds until the next request is allowed.', schema: new OA\Schema(type: 'integer'))], content: new OA\JsonContent(ref: '#/components/schemas/Error', example: ['error' => ['code' => 'too_many_requests', 'message' => 'Too many requests.']]))]
#[OA\Response(response: 'ServerError', description: 'Unexpected error on our side (no internal details are exposed).', content: new OA\JsonContent(ref: '#/components/schemas/Error', example: ['error' => ['code' => 'server_error', 'message' => 'Server error.']]))]
#[OA\Schema(
    schema: 'IsvInput',
    required: ['combustivel'],
    description: 'Only `combustivel` is always required. For `eletrico` the ISV is 0 and every other field is ignored (not required, not validated). For `gasolina` and `diesel` all the other fields below are required, except `emissao_particulas` (diesel only) and `autonomia` (hybrids only).',
    properties: [
        new OA\Property(property: 'pais_matricula', type: 'string', enum: ['uniao-europeia', 'outro'], example: 'uniao-europeia', description: 'Country of registration: EU member state or other. Required unless `combustivel` is `eletrico`.'),
        new OA\Property(property: 'estado_viatura', type: 'string', enum: ['usado', 'novo'], example: 'usado', description: 'Vehicle condition: used or new. Required unless `combustivel` is `eletrico`.'),
        new OA\Property(property: 'data_matricula', type: 'string', format: 'date', example: '2021-06-15', description: 'First registration date (YYYY-MM-DD), not in the future. Required unless `combustivel` is `eletrico`.'),
        new OA\Property(property: 'combustivel', type: 'string', enum: ['gasolina', 'diesel', 'eletrico'], example: 'gasolina', description: 'Fuel: petrol, diesel or electric (electric = ISV 0 and no other field is needed). Always required.'),
        new OA\Property(property: 'tipo_veiculo', type: 'string', enum: ['passageiros', 'hibrido', 'hibrido_plug_in'], example: 'passageiros', description: 'Vehicle type: passenger car, hybrid or plug-in hybrid. Required unless `combustivel` is `eletrico`.'),
        new OA\Property(property: 'cilindrada', type: 'integer', minimum: 1, maximum: 10000, example: 1598, description: 'Engine displacement in cc. Required unless `combustivel` is `eletrico`.'),
        new OA\Property(property: 'co2', type: 'integer', minimum: 0, maximum: 600, example: 120, description: 'CO2 emissions in g/km. Required unless `combustivel` is `eletrico`.'),
        new OA\Property(property: 'tipo_medicao', type: 'string', enum: ['WLTP', 'NEDC'], example: 'NEDC', description: 'CO2 measurement cycle. Required unless `combustivel` is `eletrico`.'),
        new OA\Property(property: 'emissao_particulas', type: 'string', enum: ['+0.0001', '-0.0001'], example: '-0.0001', description: 'Particulate emissions: `+0.0001` = above 0.0001 g/km, `-0.0001` = at or below. Required when `combustivel` is `diesel`.'),
        new OA\Property(property: 'autonomia', type: 'string', enum: ['igual_superior', 'inferior'], example: 'inferior', description: 'Electric range: `igual_superior` = 50 km or more, `inferior` = under 50 km. **Required** when `tipo_veiculo` is `hibrido` or `hibrido_plug_in`.'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'IsvBreakdown',
    nullable: true,
    description: 'ISV calculation steps in EUR (rates and reductions as 0-1 fractions). `null` for electric vehicles.',
    properties: [
        new OA\Property(property: 'engine_component', type: 'number', example: 1234.5),
        new OA\Property(property: 'environmental_component', type: 'number', example: 800.1),
        new OA\Property(property: 'applicable_rate', type: 'number', example: 1.0),
        new OA\Property(property: 'applicable_amount', type: 'number', example: 2034.6),
        new OA\Property(property: 'age_bracket', type: 'string', example: '5-6 anos'),
        new OA\Property(property: 'age_reduction_rate', type: 'number', example: 0.52),
        new OA\Property(property: 'engine_reduction', type: 'number', example: 641.97),
        new OA\Property(property: 'environmental_reduction', type: 'number', example: 416.05),
        new OA\Property(property: 'particles_surcharge', type: 'number', example: 0),
        new OA\Property(property: 'particles_reduction', type: 'number', example: 0),
        new OA\Property(property: 'total', type: 'number', example: 1523.11),
    ],
    type: 'object',
)]
class OpenApi
{
}
