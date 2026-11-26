<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Caracterização das páginas legais (Task 14), escrita contra as views antigas e que tem de
 * continuar verde depois da migração para layouts.iz: estado, h1, SEO, frases jurídicas,
 * âncoras do índice e ligações. O texto jurídico não pode mudar.
 */
class LegalPagesCharacterizationTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['address' => 'Rua Teste 1, Porto', 'email' => 'geral@izzycar.pt', 'phone' => '+351 928 459 346',
            'vat_number' => '123456789', 'facebook' => 'x', 'insta' => 'x', 'logo' => 'x'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }
    }

    public static function pages(): array
    {
        return [
            'privacidade' => ['frontend.privacy', 'Política de Privacidade'],
            'termos' => ['frontend.terms', 'Termos e Condições'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_status_h1_e_seo(string $route, string $h1): void
    {
        $html = $this->get(route($route))->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('#<h1[\s>]#', $html));
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*'.preg_quote($h1, '#').'\s*</h1>#u', $html);
        // O título começa como sempre começou; o sufixo é o do site.
        $this->assertMatchesRegularExpression('#<title>'.preg_quote($h1, '#').' \| Izzycar#u', $html);
        $description = [
            'frontend.privacy' => 'Política de privacidade da Izzycar: saiba que dados pessoais recolhemos, para que os usamos e como pode exercer os seus direitos de proteção de dados.',
            'frontend.terms' => 'Termos e condições de utilização do site e dos serviços da Izzycar: leia o que deve saber antes de pedir uma cotação ou de comprar uma viatura.',
        ][$route];
        $this->assertStringContainsString('<meta name="description" content="'.$description.'">', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $html);
        $this->assertSame(1, substr_count($html, 'name="robots"'));
        $this->assertStringContainsString('<meta property="og:site_name" content="Izzycar">', $html);
        $this->assertStringContainsString('<meta property="og:locale" content="pt_PT">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
    }

    public function test_frases_da_politica_de_privacidade(): void
    {
        $text = $this->visibleText($this->get(route('frontend.privacy'))->assertOk()->getContent());

        foreach ([
            'Na Izzycar respeitamos a sua privacidade e estamos empenhados em proteger os seus dados pessoais em plena conformidade com o Regulamento Geral sobre a Proteção de Dados (RGPD — Regulamento UE 2016/679) e a legislação portuguesa aplicável.',
            'A entidade responsável pelo tratamento dos seus dados pessoais é:',
            'NIF: 123456789',
            'Rua Teste 1, Porto',
            'geral@izzycar.pt',
            '+351 928 459 346',
            'Os dados pessoais são conservados pelo período estritamente necessário à finalidade para que foram recolhidos:',
            'Contratos e documentação de serviços 10 anos (obrigação legal fiscal)',
            'Dados de navegação / cookies analíticos 13 meses',
            'Findo o prazo, os dados são eliminados ou anonimizados de forma irreversível.',
            'Nunca vendemos os seus dados pessoais a terceiros nem os partilhamos para fins comerciais não relacionados com os nossos serviços.',
            'Tem ainda o direito de apresentar reclamação à CNPD (Comissão Nacional de Proteção de Dados) em www.cnpd.pt',
            'Pode gerir ou revogar o consentimento relativo a cookies a qualquer momento através das definições do seu browser ou do painel de gestão de cookies do site.',
            'A versão em vigor é sempre identificada pela data de atualização no topo da página.',
            'Última atualização: Junho de 2026',
        ] as $frase) {
            $this->assertStringContainsString($frase, $text);
        }
    }

    public function test_frases_dos_termos_e_condicoes(): void
    {
        $text = $this->visibleText($this->get(route('frontend.terms'))->assertOk()->getContent());

        foreach ([
            'O website www.izzycar.pt é propriedade da Izzycar (NIF 123456789), com sede em Rua Teste 1, Porto.',
            'A Izzycar reserva o direito de alterar estes Termos a qualquer momento.',
            'A responsabilidade máxima da Izzycar perante o cliente, em qualquer circunstância, não excederá o valor pago pelo serviço em causa.',
            'Estes Termos e Condições são regidos e interpretados de acordo com a lei portuguesa',
            'será competente o tribunal da comarca da sede da Izzycar, salvo disposição legal imperativa em contrário.',
            'Os preços definitivos são os constantes nas cotações formais emitidas pela Izzycar',
            'A continuação da navegação neste website implica o consentimento na utilização de cookies essenciais.',
            'geral@izzycar.pt',
            '+351 928 459 346',
            'Última atualização: Junho de 2026',
            'Última atualização: Janeiro de 2026',
        ] as $frase) {
            $this->assertStringContainsString($frase, $text);
        }
    }

    public function test_indice_e_ancoras_da_politica(): void
    {
        $this->assertAnchors('frontend.privacy', ['responsavel', 'dados', 'base-juridica', 'finalidade', 'conservacao',
            'partilha', 'direitos', 'cookies', 'transferencias', 'alteracoes']);
    }

    public function test_indice_e_ancoras_dos_termos(): void
    {
        $this->assertAnchors('frontend.terms', ['ambito', 'servicos', 'utilizacao', 'precos', 'propriedade',
            'responsabilidade', 'privacidade', 'cookies', 'links', 'lei', 'contacto']);
    }

    public function test_titulos_das_seccoes(): void
    {
        $privacy = $this->visibleHeadings($this->get(route('frontend.privacy'))->getContent(), ['responsavel', 'dados', 'base-juridica', 'finalidade', 'conservacao', 'partilha', 'direitos', 'cookies', 'transferencias', 'alteracoes']);
        $this->assertSame(['Responsável pelo tratamento', 'Dados recolhidos', 'Base jurídica do tratamento',
            'Finalidade do tratamento', 'Conservação dos dados', 'Partilha de dados', 'Os seus direitos', 'Cookies',
            'Transferências internacionais', 'Alterações a esta Política'], $privacy);

        $terms = $this->visibleHeadings($this->get(route('frontend.terms'))->getContent(), ['ambito', 'servicos', 'utilizacao', 'precos', 'propriedade', 'responsabilidade', 'privacidade', 'cookies', 'links', 'lei', 'contacto']);
        $this->assertSame(['Âmbito e identificação', 'Serviços prestados', 'Utilização do website', 'Informação e preços',
            'Propriedade intelectual', 'Responsabilidade', 'Privacidade e dados pessoais', 'Cookies', 'Links externos',
            'Lei aplicável e resolução de litígios', 'Contactos'], $terms);
    }

    public function test_ligacoes_do_texto_juridico(): void
    {
        $privacy = $this->get(route('frontend.privacy'))->getContent();
        $this->assertStringContainsString('href="mailto:geral@izzycar.pt"', $privacy);
        $this->assertStringContainsString('href="tel:+351 928 459 346"', $privacy);
        $this->assertStringContainsString('href="https://www.cnpd.pt"', $privacy);
        $this->assertStringContainsString('href="'.route('frontend.terms').'"', $privacy);

        $terms = $this->get(route('frontend.terms'))->getContent();
        $this->assertStringContainsString('href="mailto:geral@izzycar.pt"', $terms);
        $this->assertStringContainsString('href="tel:+351 928 459 346"', $terms);
        $this->assertStringContainsString('href="'.route('frontend.privacy').'"', $terms);
        $this->assertStringContainsString('href="'.route('frontend.privacy').'#cookies"', $terms);
    }

    private function assertAnchors(string $route, array $ids): void
    {
        $html = $this->get(route($route))->getContent();
        foreach ($ids as $id) {
            $this->assertStringContainsString('href="#'.$id.'"', $html, "índice sem #$id");
            $this->assertMatchesRegularExpression('#\sid="'.preg_quote($id, '#').'"#', $html, "sem id=$id");
        }
    }

    /** Primeiro h2 a seguir a cada id de secção (o rodapé do site também tem h2). */
    private function visibleHeadings(string $html, array $ids): array
    {
        return array_map(function ($id) use ($html) {
            $this->assertSame(1, preg_match('#\sid="'.preg_quote($id, '#').'"[^>]*>.*?<h2[^>]*>(.*?)</h2>#s', $html, $m), "sem h2 em #$id");

            return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[1]))));
        }, $ids);
    }

    private function visibleText(string $html): string
    {
        $html = preg_replace('#<script\b.*?</script>#si', ' ', $html);
        $html = preg_replace('#<[^>]+>#', ' ', $html);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
