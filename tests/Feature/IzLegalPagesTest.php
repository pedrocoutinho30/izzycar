<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Páginas legais no novo design (Task 14). A caracterização do comportamento antigo está em
 * LegalPagesCharacterizationTest; aqui verifica-se o design novo e, sobretudo, que o texto
 * jurídico não mudou: a zona [data-legal-body] tem de conter, palavra por palavra (a menos de
 * espaços), o texto da página antiga guardado em tests/Fixtures/legal/*.txt.
 */
class IzLegalPagesTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        // Os mesmos valores com que os fixtures foram gerados a partir das views antigas.
        foreach (['address' => 'Rua Teste 1, Porto', 'email' => 'geral@izzycar.pt', 'phone' => '+351 928 459 346',
            'vat_number' => '123456789', 'facebook' => 'x', 'insta' => 'x', 'logo' => 'x'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }
    }

    public static function pages(): array
    {
        return [
            'privacidade' => ['frontend.privacy', 'privacy', 'Política de Privacidade'],
            'termos' => ['frontend.terms', 'terms', 'Termos e Condições'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_estrutura_do_novo_layout(string $route, string $fixture, string $h1): void
    {
        $html = $this->get(route($route))->assertOk()->getContent();

        $this->assertStringContainsString('data-layout="iz"', $html);
        $this->assertSame(1, preg_match_all('#<h1[\s>]#', $html), 'tem de haver um só h1');
        $this->assertStringNotContainsString('class="lp-', $html);
        $this->assertStringNotContainsString('bootstrap', $html);
        $this->assertStringNotContainsString('jquery', strtolower($html));
        $this->assertStringContainsString('class="iz-legal-body iz-prose" data-legal-body', $html);
        // Aviso de cookies do layout novo, com os ids de que o script de consentimento depende.
        foreach (['id="cookieModal"', 'id="acceptAll"', 'id="rejectAll"'] as $id) {
            $this->assertStringContainsString($id, $html);
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_seo_igual_ao_caracterizado(string $route, string $fixture, string $h1): void
    {
        $html = $this->get(route($route))->getContent();

        $this->assertMatchesRegularExpression('#<title>'.preg_quote($h1, '#').' \| Izzycar#u', $html);
        $description = [
            'frontend.privacy' => 'Política de privacidade da Izzycar: saiba que dados pessoais recolhemos, para que os usamos e como pode exercer os seus direitos de proteção de dados.',
            'frontend.terms' => 'Termos e condições de utilização do site e dos serviços da Izzycar: leia o que deve saber antes de pedir uma cotação ou de comprar uma viatura.',
        ][$route];
        $this->assertStringContainsString('<meta name="description" content="'.$description.'">', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $html);
        $this->assertSame(1, substr_count($html, 'name="robots"'));
        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="Izzycar">', $html);
        $this->assertStringContainsString('<meta property="og:locale" content="pt_PT">', $html);
        // Acrescentados com o novo layout: canonical e og:url explícitos.
        $this->assertStringContainsString('<link rel="canonical" href="'.route($route).'">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="'.route($route).'">', $html);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_texto_juridico_igual_ao_da_pagina_antiga(string $route, string $fixture, string $h1): void
    {
        $html = $this->get(route($route))->getContent();

        $start = strpos($html, 'data-legal-body');
        $this->assertNotFalse($start);
        $start = strpos($html, '>', $start) + 1; // depois da etiqueta de abertura
        $end = strpos($html, '</main>', $start);
        $this->assertNotFalse($end);

        $novo = $this->normalize(substr($html, $start, $end - $start));
        $antigo = trim(file_get_contents(__DIR__.'/../Fixtures/legal/'.$fixture.'.txt'));

        $this->assertSame($antigo, $novo, 'O texto jurídico mudou.');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_indice_aponta_para_ids_que_existem(string $route, string $fixture, string $h1): void
    {
        $html = $this->get(route($route))->getContent();

        preg_match_all('#<a href="\#([a-z-]+)">#', $html, $m);
        $this->assertGreaterThanOrEqual(10, count($m[1]));
        $this->assertSame(count($m[1]), count(array_unique($m[1])));
        foreach ($m[1] as $id) {
            $this->assertSame(1, preg_match_all('#<section class="iz-legal-sec" id="'.$id.'">#', $html), "id #$id em falta ou repetido");
        }
        // Cada secção do texto está no índice.
        preg_match_all('#<section class="iz-legal-sec" id="([a-z-]+)">#', $html, $s);
        $this->assertEqualsCanonicalizing($s[1], $m[1]);
    }

    public function test_frases_chave_literais(): void
    {
        $privacy = $this->normalize($this->get(route('frontend.privacy'))->getContent());
        foreach ([
            'A entidade responsável pelo tratamento dos seus dados pessoais é:',
            'Contratos e documentação de serviços 10 anos (obrigação legal fiscal)',
            'Tem ainda o direito de apresentar reclamação à CNPD (Comissão Nacional de Proteção de Dados) em www.cnpd.pt',
            'A versão em vigor é sempre identificada pela data de atualização no topo da página.',
        ] as $frase) {
            $this->assertStringContainsString($frase, $privacy);
        }

        $terms = $this->normalize($this->get(route('frontend.terms'))->getContent());
        foreach ([
            'A responsabilidade máxima da Izzycar perante o cliente, em qualquer circunstância, não excederá o valor pago pelo serviço em causa.',
            'será competente o tribunal da comarca da sede da Izzycar, salvo disposição legal imperativa em contrário.',
        ] as $frase) {
            $this->assertStringContainsString($frase, $terms);
        }
    }

    public function test_hero_mostra_a_data_no_topo_e_o_ultimo_h1_da_politica(): void
    {
        $privacy = $this->normalize($this->get(route('frontend.privacy'))->getContent());
        $this->assertStringContainsString('Proteção de Dados · RGPD Política de Privacidade Transparência e respeito pelos seus dados pessoais Última atualização: Junho de 2026 · 10 secções', $privacy);

        $terms = $this->normalize($this->get(route('frontend.terms'))->getContent());
        $this->assertStringContainsString('Termos de Utilização Termos e Condições Regras e condições de utilização dos nossos serviços e website Última atualização: Junho de 2026 · 11 secções', $terms);
    }

    public function test_ligacoes_do_texto_juridico_continuam_a_funcionar(): void
    {
        $privacy = $this->get(route('frontend.privacy'))->getContent();
        foreach (['href="mailto:geral@izzycar.pt"', 'href="tel:+351 928 459 346"', 'href="https://www.cnpd.pt" target="_blank" rel="noopener"', 'href="'.route('frontend.terms').'"'] as $link) {
            $this->assertStringContainsString($link, $privacy);
        }

        $terms = $this->get(route('frontend.terms'))->getContent();
        foreach (['href="mailto:geral@izzycar.pt"', 'href="'.route('frontend.privacy').'"', 'href="'.route('frontend.privacy').'#cookies"'] as $link) {
            $this->assertStringContainsString($link, $terms);
        }
    }

    public function test_cookies_continua_a_redirecionar_para_a_politica(): void
    {
        $this->get('/cookies')->assertRedirect();
    }

    private function normalize(string $html): string
    {
        $html = preg_replace('#<script\b.*?</script>#si', ' ', $html);
        $html = preg_replace('#<[^>]+>#', ' ', $html);
        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
