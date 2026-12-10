<?php

namespace App\Support\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/** Converte qualquer exceção de /api/v1/* no erro padrão (em inglês, sem detalhes internos). */
final class ApiErrorRenderer
{
    public static function render(Request $request, Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => ApiError::response('validation_failed', 'The given data was invalid.', 422, $e->errors()),
            $e instanceof AuthenticationException => ApiError::response('unauthenticated', 'Invalid or missing API key.', 401),
            $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => ApiError::response('forbidden', $e->getMessage() !== '' ? $e->getMessage() : 'This action is forbidden.', 403),
            $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => ApiError::response('not_found', 'Resource not found.', 404),
            $e instanceof MethodNotAllowedHttpException => ApiError::response('method_not_allowed', 'Method not allowed.', 405, null, $e->getHeaders()),
            $e instanceof ThrottleRequestsException => ApiError::response('too_many_requests', 'Too many requests.', 429, null, $e->getHeaders()),
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 403 => ApiError::response("forbidden", $e->getMessage() !== "" ? $e->getMessage() : "This action is forbidden.", 403),
            $e instanceof HttpExceptionInterface => ApiError::response('http_error', 'The request could not be processed.', $e->getStatusCode(), null, $e->getHeaders()),
            default => ApiError::response('server_error', 'Server error.', 500),
        };
    }
}
