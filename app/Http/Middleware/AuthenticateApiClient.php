<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use App\Support\Api\ApiError;
use Closure;
use Illuminate\Http\Request;

/** Autentica a API de parceiros por "Authorization: Bearer <chave>" (tabela api_clients). */
class AuthenticateApiClient
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        $client = ApiClient::findByKey((string) $request->bearerToken());
        if (! $client) {
            return ApiError::response('unauthenticated', 'Invalid or missing API key.', 401);
        }

        $client->touchLastUsed();
        $request->attributes->set('api_client', $client);

        return $next($request);
    }
}
