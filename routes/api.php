<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

use App\Models\Brand;
use App\Models\ModelCar;

Route::get('/models/{brand}', function ($brandId) {
    return Brand::findOrFail($brandId)->modelCars()->select('id', 'name')->get();
});

Route::get('/years/{model}', function ($modelId) {
    return ModelCar::findOrFail($modelId)->modelYears()->pluck('year')->unique()->sort()->values();
});

use App\Http\Controllers\Api\WhatsAppWebhookController;

Route::prefix('whatsapp')->middleware('throttle:whatsapp-webhook')->group(function () {
    Route::get('/webhook', [WhatsAppWebhookController::class, 'verify'])->name('api.whatsapp.verify');
    Route::post('/webhook', [WhatsAppWebhookController::class, 'handle'])
        ->middleware('verifyWhatsAppSignature')
        ->name('api.whatsapp.handle');
});



// Receção de leads de sistemas externos (EVEXPERIENCE…), protegida por token fixo.
Route::post('/lead', [\App\Http\Controllers\Api\LeadApiController::class, 'store'])
    ->middleware('leadApiToken')
    ->name('api.lead.store');

// API de parceiros (v1): autenticada por chave (api_clients), erros padronizados em inglês.
Route::prefix('v1')
    ->middleware(['api.locale', 'api.client', 'throttle:partner-api'])
    ->name('api.v1.')
    ->group(function () {
        Route::post('/isv/calculate', [\App\Http\Controllers\Api\V1\IsvController::class, 'calculate'])->name('isv.calculate');
        Route::post('/import-costs/simulate', [\App\Http\Controllers\Api\V1\ImportCostController::class, 'simulate'])->name('import-costs.simulate');
        Route::post('/quotes', [\App\Http\Controllers\Api\V1\QuoteController::class, 'store'])
            ->middleware('throttle:partner-api-quotes')
            ->name('quotes.store');
    });
