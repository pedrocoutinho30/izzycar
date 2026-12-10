<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ImportCostSimulateRequest;
use App\Services\ImportCostSimulator;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class ImportCostController extends Controller
{
    #[OA\Post(
        path: '/import-costs/simulate',
        summary: 'Simulate the total import cost',
        description: 'ISV + service costs + vehicle price. Calculation only: nothing is stored and no lead is created.',
        tags: ['Import costs'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            allOf: [
                new OA\Schema(ref: '#/components/schemas/IsvInput'),
                new OA\Schema(required: ['car_value'], properties: [
                    new OA\Property(property: 'car_value', type: 'number', minimum: 500, maximum: 999999, example: 20000, description: 'Vehicle purchase price in EUR (500 to 999,999).'),
                ], type: 'object'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Simulation result. For electric vehicles `isv` is 0 and `isv_breakdown` is null.', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', properties: [
                    new OA\Property(property: 'car_value', type: 'number', example: 20000),
                    new OA\Property(property: 'isv', type: 'number', example: 1523.11),
                    new OA\Property(property: 'isv_breakdown', ref: '#/components/schemas/IsvBreakdown'),
                    new OA\Property(property: 'services_total', type: 'number', example: 2070, description: 'Total of IzzyCar service costs (commission, inspection, transport, IMT, IPO, registration, plates).'),
                    new OA\Property(property: 'total_cost', type: 'number', example: 23593.11),
                    new OA\Property(property: 'currency', type: 'string', example: 'EUR'),
                ], type: 'object'),
            ], type: 'object')),
        new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        new OA\Response(response: 500, ref: '#/components/responses/ServerError'),
        ],
    )]
    public function simulate(ImportCostSimulateRequest $request, ImportCostSimulator $simulator): JsonResponse
    {
        $r = $simulator->simulate($request->isvInput(), (float) $request->input('car_value'));

        return response()->json(['data' => [
            'car_value' => $r->carValue,
            'isv' => $r->isv->isv,
            'isv_breakdown' => $r->isv->breakdown,
            'services_total' => $r->servicesTotal,
            'total_cost' => $r->totalCost,
            'currency' => 'EUR',
        ]]);
    }
}
