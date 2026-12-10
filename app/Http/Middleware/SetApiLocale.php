<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** A API responde sempre em inglês (mensagens de validação incluídas). */
class SetApiLocale
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale('en');

        return $next($request);
    }
}
