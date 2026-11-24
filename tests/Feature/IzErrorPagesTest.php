<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Páginas de erro 404 e 429 no design novo (layouts.iz, chrome "bare"). Os pedidos são reais: um 404 de rota
 * inexistente é desenhado sem o grupo de middleware `web` (sem sessão iniciada), por isso a página não pode depender
 * de sessão, CSRF nem de definições na BD.
 */
class IzErrorPagesTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private function assertPaginaErro($resp, string $codigo, string $titulo): void
    {
        $html = $resp->getContent();
        $resp->assertStatus((int) $codigo);
        $this->assertStringContainsString('data-layout="iz"', $html);
        $this->assertStringContainsString('data-chrome="bare"', $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'exatamente um h1');
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $html);
        $this->assertStringContainsString('<html lang="pt-PT">', $html);
        $this->assertStringContainsString("<title>$titulo", $html);
        $this->assertStringContainsString('href="'.url('/').'"', $html);
        $this->assertStringContainsString('Voltar à página inicial', $html);
        $this->assertStringContainsString('geral@izzycar.pt', $html);
        $this->assertStringContainsString($codigo, strip_tags($html));
        $this->assertStringNotContainsString('linear-gradient', $html);
    }

    public function test_url_inexistente_devolve_404_no_design_novo(): void
    {
        $r = $this->get('/rota-que-nao-existe');
        $this->assertPaginaErro($r, '404', 'Página não encontrada');
        $r->assertSee('Ver viaturas')->assertSee('Pedir proposta');
        $this->assertStringContainsString(route('vehicles.list'), $r->getContent());
        $this->assertStringContainsString(route('frontend.form-import'), $r->getContent());
    }

    public function test_404_sem_definicoes_na_bd_nem_sessao_iniciada(): void
    {
        Cache::flush();
        $this->assertSame(0, Setting::count());
        // Sem grupo web: nenhuma sessão iniciada neste pedido.
        $r = $this->get('/rota-que-nao-existe');
        $this->assertPaginaErro($r, '404', 'Página não encontrada');
        $this->assertFalse(session()->isStarted());
    }

    public function test_404_usa_email_e_telefone_das_definicoes(): void
    {
        Setting::create(['title' => 'Email', 'label' => 'email', 'value' => 'ola@exemplo.pt']);
        Setting::create(['title' => 'Telefone', 'label' => 'phone', 'value' => '+351 910 000 000']);
        Cache::flush();
        $this->get('/rota-que-nao-existe')
            ->assertNotFound()
            ->assertSee('mailto:ola@exemplo.pt', false)
            ->assertSee('tel:+351910000000', false);
    }

    public function test_404_de_viatura_e_de_noticia_usam_a_pagina_nova(): void
    {
        $this->assertPaginaErro($this->get('/viaturas/x/y/zzz'), '404', 'Página não encontrada');
        $this->assertPaginaErro($this->get('/noticias/nao-existe'), '404', 'Página não encontrada');
    }

    public function test_404_do_backoffice_como_visitante_mantem_comportamento_e_nao_exige_login(): void
    {
        $r = $this->get('/gestao/rota-inexistente');
        // Comportamento atual: rota inexistente dentro de /gestao não casa com o grupo auth, logo é 404 simples.
        $this->assertPaginaErro($r, '404', 'Página não encontrada');
        $this->assertStringNotContainsString('gestao', strtolower(strip_tags($r->getContent())));
    }

    public function test_429_de_abort_usa_a_pagina_nova(): void
    {
        Route::get('/_teste-429', fn () => abort(429, '', ['Retry-After' => '60']));
        $r = $this->get('/_teste-429');
        $this->assertPaginaErro($r, '429', 'Demasiados pedidos');
        $r->assertHeader('Retry-After', '60');
        $r->assertSee('Demasiados pedidos, tente novamente dentro de um minuto.');
        $this->assertStringNotContainsString(route('vehicles.list'), $r->getContent());
    }

    public function test_429_do_throttle_real_usa_a_pagina_nova(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->call('POST', '/retomas', ['x' => 'y']);
        }
        $r = $this->call('POST', '/retomas', ['x' => 'y']);
        $this->assertPaginaErro($r, '429', 'Demasiados pedidos');
        $this->assertNotNull($r->headers->get('Retry-After'));
    }
}
