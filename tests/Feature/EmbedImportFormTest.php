<?php

namespace Tests\Feature;

use App\Support\EmbedTheme;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class EmbedImportFormTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    public function test_embed_permite_iframe_e_aplica_personalizacao(): void
    {
        $res = $this->get('/embed/formulario-importacao?cor=0a5&cor2=%23ffaa00&logo=https://x.pt/l.png&nome=Auto%20X&angariador=ABC');

        $res->assertOk()
            ->assertHeaderMissing('X-Frame-Options')
            ->assertSee('--iz-accent: #0a5', false)
            ->assertSee('--iz-accent-light: #ffaa00', false)
            ->assertSee('https://x.pt/l.png', false)
            ->assertSee('Parceria Auto X × Izzycar')
            ->assertSee('value="ABC"', false);
        $this->assertStringContainsString('frame-ancestors', $res->headers->get('Content-Security-Policy'));
    }

    public function test_sem_logo_nem_nome_nao_mostra_referencia_de_parceria(): void
    {
        $this->get('/embed/formulario-importacao')->assertOk()->assertDontSee('<header class="iz-embed__partnership"', false);
    }

    public function test_valores_invalidos_sao_ignorados(): void
    {
        $this->assertNull(EmbedTheme::color('red;}</style>'));
        $this->assertNull(EmbedTheme::logo('http://x.pt/l.png'));
        $this->assertNull(EmbedTheme::logo('javascript:alert(1)'));
    }

    /** O CSRF é desligado nos testes, por isso verifica-se diretamente a lista de exceções do middleware. */
    public function test_post_do_embed_esta_fora_da_verificacao_csrf(): void
    {
        $mw = new \App\Http\Middleware\VerifyCsrfToken(app(), app('encrypter'));
        $inExcept = new \ReflectionMethod($mw, 'inExceptArray');
        $lista = json_encode($mw->getExcludedPaths());

        $this->assertTrue($inExcept->invoke($mw, \Illuminate\Http\Request::create('/embed/formulario-importacao', 'POST')), $lista);
        $this->assertFalse($inExcept->invoke($mw, \Illuminate\Http\Request::create('/formulario-importacao', 'POST')), $lista);
    }

    public function test_layout_aceita_logo_inline_apenas_por_postmessage_validado(): void
    {
        // O logo inline não vai no endereço: o layout traz o recetor com a validação (data: de imagem ou https).
        $this->get('/embed/formulario-importacao')->assertOk()
            ->assertSee("m.izzycar !== 'logo'", false)
            ->assertSee('data-generic-text="Em parceria com a Izzycar"', false);
    }
}
