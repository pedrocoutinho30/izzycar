<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\Page;
use App\Models\PageType;
use App\Models\Setting;
use App\Models\V3Vehicle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Rastreio de ligações internas: visita as páginas públicas e pede cada href/action interno.
 * Falha se alguma ligação devolver 404/410/5xx ou se passar por uma cadeia de redirecionamentos.
 */
class InternalLinksCrawlTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    /** Prefixos que não são páginas (ficheiros estáticos, backoffice, endpoints). */
    private const SKIP = '#^/(storage|img|images|css|js|fonts|vendor|build|gestao|api|login|logout|embed\.js|sw\.js|favicon|manifest|mobile-manifest|offline)#';

    private function fixtures(): array
    {
        foreach (['address', 'email', 'facebook', 'insta', 'phone', 'vat_number', 'logo'] as $label) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => 'x']);
        }
        // Páginas de CMS necessárias às páginas públicas (home, legalização, importação, consignação).
        $type = PageType::create(['name' => 'Home']);
        foreach (['homepage' => 'Home', 'legalizacao-automovel' => 'Legalização Automóvel', 'importacoes' => 'Importações', 'consignacao-automovel' => 'Consignação', 'venda-automovel' => 'Venda'] as $slug => $title) {
            Page::create(['title' => $title, 'slug' => $slug, 'page_type_id' => $type->id]);
        }
        // FIELD() é só de MySQL: emulação para o sqlite.
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });
        V3Vehicle::unguard();
        $v = V3Vehicle::create(['reference' => 'IZ-1', 'brand' => 'Audi', 'model' => 'A3', 'show_online' => true]);
        V3Vehicle::reguard();
        $n = NewsArticle::create(['title' => 'Teste', 'slug' => 'teste', 'status' => 'Publicado', 'published_at' => now()->subDay(), 'content' => '<p>x</p>']);

        return ['/', '/viaturas', '/viaturas/audi/a3/IZ-1', '/legalizacao', '/importacao', '/retomas', '/venda', '/consignacao',
            '/consignacao/avaliacao', '/noticias', '/noticias/teste', '/simulador-custos', '/simulador-mobilidade-eletrica',
            '/formulario-importacao', '/formulario-legalizacao', '/politica-privacidade', '/termos-condicoes', '/seja-angariador',
            '/brevemente', '/embed/formulario-importacao'];
    }

    private function internal(string $html): array
    {
        $out = [];
        preg_match_all('/<(?:a|link)\b[^>]*?\bhref=["\']([^"\']+)["\']/i', $html, $m);
        foreach ($m[1] as $u) {
            $u = html_entity_decode(trim($u));
            if (preg_match('#^(mailto:|tel:|javascript:|\#|data:|whatsapp:|sms:)#i', $u)) {
                continue;
            }
            if (preg_match('#^https?://#i', $u)) {
                $host = preg_quote((string) parse_url((string) config('app.url'), PHP_URL_HOST), '#');
                if (! preg_match('#^https?://(www\.)?(izzycar\.pt|localhost|'.$host.')(?=[/?\#]|$)#i', $u)) {
                    continue;
                }
                $u = preg_replace('#^https?://[^/]+#i', '', $u) ?: '/';
            }
            if ($u[0] !== '/' || str_starts_with($u, '//')) {
                continue;
            }
            $u = preg_replace('/#.*$/', '', $u);
            if (preg_match(self::SKIP, $u)) {
                continue;
            }
            $out[$u] = true;
        }

        return array_keys($out);
    }

    public function test_internal_links_resolve(): void
    {
        Cache::flush();
        $pages = $this->fixtures();
        $problems = [];
        $checked = [];

        foreach ($pages as $page) {
            $res = $this->get($page);
                        if ($res->getStatusCode() !== 200) {
                $problems[] = "PÁGINA $page => {$res->getStatusCode()}";

                continue;
            }
            foreach ($this->internal($res->getContent()) as $link) {
                if (isset($checked[$link])) {
                    $checked[$link][] = $page;

                    continue;
                }
                $checked[$link] = [$page];
                $r = $this->get($link);
                $code = $r->getStatusCode();
                if ($link === '/manual-angariador') {
                    continue; // exige login por desenho: redireciona para o login
                }
                if ($code >= 300 && $code < 400) {
                    $loc = $r->headers->get('Location');
                    $path = preg_replace('#^https?://[^/]+#', '', (string) $loc) ?: '/';
                    $r2 = $this->get($path);
                    $problems[] = "REDIRECT $link => $code $loc (destino {$r2->getStatusCode()}) em $page";
                } elseif ($code !== 200) {
                    $problems[] = "QUEBRADO $link => $code em $page";
                }
            }
        }

        fwrite(STDERR, "\nLigações verificadas: ".count($checked)."\n".implode("\n", $problems)."\n");
        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /** URLs antigos com destino definitivo: 301 direto (sem cadeia) para uma página que responde 200. */
    public function test_legacy_urls_redirect_permanently_to_live_pages(): void
    {
        $this->fixtures();
        foreach (['/contactos' => '/formulario-importacao', '/cookies' => '/politica-privacidade', '/registo-angariador' => '/seja-angariador'] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect(url($new));
            $this->get($new)->assertOk();
        }
    }

    /** Páginas removidas sem substituto adequado continuam a 404 (não vão para a homepage). */
    public function test_removed_pages_stay_404(): void
    {
        foreach (['/sobre-nos', '/servicos', '/parceiros', '/admin', '/home'] as $gone) {
            $this->get($gone)->assertNotFound();
        }
    }
}
