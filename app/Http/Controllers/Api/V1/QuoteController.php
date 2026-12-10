<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreQuoteRequest;
use App\Models\ApiClient;
use App\Services\ImportQuoteSubmission;
use App\Services\Quote\ImportQuoteContext;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class QuoteController extends Controller
{
    #[OA\Post(
        path: '/quotes',
        summary: 'Submit an import quote request',
        description: 'Creates the request in the IzzyCar back office, attributed to your partner code and tagged with the origin `API · <site> (<partner>)`. An existing customer (same email or phone) is reused. Trade-in data is not accepted.',
        tags: ['Quotes'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/QuoteInput')),
        responses: [
            new OA\Response(response: 201, description: 'Request created.', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', properties: [
                    new OA\Property(property: 'id', type: 'integer', example: 123),
                    new OA\Property(property: 'reference', type: 'string', example: 'Q000123'),
                    new OA\Property(property: 'client_created', type: 'boolean', description: '`false` when an existing customer was matched by email or phone.', example: true),
                ], type: 'object'),
            ], type: 'object')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
            new OA\Response(response: 500, ref: '#/components/responses/ServerError'),
        ],
    )]
    public function store(StoreQuoteRequest $request, ImportQuoteSubmission $submission): JsonResponse
    {
        /** @var ApiClient $apiClient */
        $apiClient = $request->attributes->get('api_client');
        $partner = $apiClient->partner;

        // Código inexistente ou de outro parceiro: mesma resposta (não revela códigos).
        if (! $partner->referral_code || ! hash_equals($partner->referral_code, (string) $request->input('partner_code'))) {
            abort(403, 'The partner_code does not match the partner of this API key.');
        }

        $data = $request->safe()->except(['partner_code', 'version', 'data_processing_consent', 'newsletter_consent']);
        $data['submodel'] = $request->input('version');
        $data['data_processing_consent'] = true;
        $data['newsletter_consent'] = $request->boolean('newsletter_consent');

        $result = $submission->submit($data, new ImportQuoteContext(
            partner: $partner,
            timelineChannel: "Pedido recebido via API ({$apiClient->originLabel()}).",
            originLabel: $apiClient->originLabel(),
        ));

        return response()->json(['data' => [
            'id' => $result->proposal->id,
            'reference' => 'Q' . str_pad((string) $result->proposal->id, 6, '0', STR_PAD_LEFT),
            'client_created' => $result->clientCreated,
        ]], 201);
    }
}
