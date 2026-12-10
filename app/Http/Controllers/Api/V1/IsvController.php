<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IsvCalculateRequest;
use App\Services\IsvCalculator;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class IsvController extends Controller
{
    #[OA\Post(
        path: '/isv/calculate',
        summary: 'Calculate the ISV',
        description: 'Calculates the Portuguese ISV (table A) for an imported vehicle. Electric vehicles return `isv: 0`.',
        tags: ['ISV'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/IsvInput')),
        responses: [
            new OA\Response(response: 200, description: 'ISV calculated.', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', properties: [
                    new OA\Property(property: 'isv', type: 'number', example: 1523.11),
                    new OA\Property(property: 'currency', type: 'string', example: 'EUR'),
                    new OA\Property(property: 'breakdown', ref: '#/components/schemas/IsvBreakdown'),
                ], type: 'object'),
            ], type: 'object')),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        new OA\Response(response: 500, ref: '#/components/responses/ServerError'),
        ],
    )]
    public function calculate(IsvCalculateRequest $request, IsvCalculator $calculator): JsonResponse
    {
        $result = $calculator->calculate($request->isvInput());

        return response()->json(['data' => [
            'isv' => $result->isv,
            'currency' => 'EUR',
            'breakdown' => $result->breakdown,
        ]]);
    }
}
