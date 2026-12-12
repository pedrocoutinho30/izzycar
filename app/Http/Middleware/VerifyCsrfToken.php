<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'csp-report', // relatórios automáticos do browser, sem token
        // Formulário incorporado em sites de parceiros: os browsers descartam os cookies de sessão (SameSite=Lax)
        // dentro de um iframe de outro domínio, por isso não há token válido. Protege-o o honeypot e o throttle.
        'embed/*',
    ];
}
