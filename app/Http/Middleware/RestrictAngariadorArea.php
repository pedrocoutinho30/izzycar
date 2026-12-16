<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Um utilizador cujo único papel é "angariador" só pode aceder às rotas listadas
 * em ROTAS_PERMITIDAS — todo o resto do backoffice fica
 * bloqueado, mesmo que a rota exista e não tenha outra proteção própria.
 *
 * Também se aplica durante impersonation (o admin a "ver como" um angariador
 * fica sujeito às mesmas regras, tal como o próprio angariador veria).
 *
 * Um utilizador sem nenhum perfil não tem acesso ao backoffice.
 */
class RestrictAngariadorArea
{
    /**
     * O portal do angariador é só de visibilidade: processos (cotações convertidas)
     * com o estado, comissões e o próprio contrato, e a lista de leads só com o nome e se
     * já foi enviada uma cotação. Contactos, notas, cotações e follow-ups não estão
     * acessíveis a quem só tem este perfil.
     */
    public const ROTAS_PERMITIDAS = [
        'admin.angariador.dashboard',
        'admin.angariador.leads',
        'admin.angariador.convertidas',
        'admin.angariador.convertidas.show',
        'admin.angariador.comissoes',
        'admin.angariador.comissoes.comprovativo',
        'admin.angariador.contrato',
        'admin.angariador.stop-impersonating',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->roles->isEmpty()) {
            abort(403, 'A sua conta não tem nenhum perfil atribuído. Contacte a administração.');
        }

        if (!$user || !$user->isAngariadorOnly()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName() ?? '';

        if (!in_array($routeName, self::ROTAS_PERMITIDAS, true)) {
            abort(403, 'Sem acesso a esta área.');
        }

        return $next($request);
    }
}
