<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IzSetLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('web')->get('/iz-test-locale', fn () => app()->getLocale());
        Route::middleware('web')->get('/en/iz-test-locale', fn () => app()->getLocale());
    }

    public function test_accept_language_sem_cookie(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);
        $this->withHeader('Accept-Language', 'en')->get('/iz-test-locale')->assertSee('en');
    }

    public function test_cookie_vence_o_header(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);
        $this->withHeader('Accept-Language', 'en')
            ->withUnencryptedCookie('iz_locale', 'pt')
            ->get('/iz-test-locale')->assertSee('pt');
    }

    public function test_prefixo_vence_o_cookie(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);
        $this->withUnencryptedCookie('iz_locale', 'pt')
            ->get('/en/iz-test-locale')->assertSee('en');
    }

    public function test_idioma_nao_ativo_cai_em_pt(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);
        $this->withHeader('Accept-Language', 'de')->get('/iz-test-locale')->assertSee('pt');
    }

    public function test_so_pt_nao_escreve_cookie(): void
    {
        $r = $this->withHeader('Accept-Language', 'en')->get('/iz-test-locale');
        $r->assertSee('pt');
        $r->assertCookieMissing('iz_locale');
    }
}
