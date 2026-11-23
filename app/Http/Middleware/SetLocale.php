<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = Locale::resolve($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);

        // Com um só idioma ativo não se escreve cookie nem se redireciona.
        if (Locale::isMultilingual() && Locale::fromPrefix($request) === $locale
            && $request->cookie(config('locales.cookie', 'iz_locale')) !== $locale) {
            Cookie::queue(config('locales.cookie', 'iz_locale'), $locale, 60 * 24 * 365);
        }

        return $response;
    }
}
