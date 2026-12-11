<?php

namespace App\Http\Middleware;

use App\Support\EmbedTheme;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rotas /embed/*: deixa o formulário ser mostrado num iframe de outros sites e lê a personalização (cores, logo, parceiro).
 * O resto do site continua com X-Frame-Options/frame-ancestors 'self' (ver public/.htaccess e config/security.php).
 * Domínios permitidos: EMBED_FRAME_ANCESTORS (lista separada por espaços; por omissão qualquer site, o formulário é público).
 */
class EmbedFrame
{
    public function handle(Request $request, Closure $next)
    {
        $request->attributes->set('embed', EmbedTheme::fromRequest($request));

        $response = $next($request);

        if ($response instanceof Response) {
            $response->headers->remove('X-Frame-Options');
            $response->headers->set('Content-Security-Policy', 'frame-ancestors '.config('security.embed_frame_ancestors', '*'));
        }

        return $response;
    }
}
