<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CostSimulator;
use App\Models\NewsArticle;
use App\Models\Page;
use App\Models\PageType;
use App\Models\Setting;
use App\Models\V3Vehicle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Títulos e descrições: padrão "<tema> | Izzycar", fallbacks por rota (lang/pt/seo.php) e og:image por omissão. */
class SeoMetaFallbackTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        foreach (['address', 'email', 'facebook', 'insta', 'phone', 'vat_number', 'logo'] as $label) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => 'x']);
        }
        $type = PageType::create(['name' => 'Home']);
        foreach (['homepage' => 'Home', 'legalizacao-automovel' => 'Legalização Automóvel', 'importacoes' => 'Importações', 'consignacao-automovel' => 'Consignação', 'venda-automovel' => 'Venda', 'retomas' => 'Retomas'] as $slug => $t) {
            Page::create(['title' => $t, 'slug' => $slug, 'page_type_id' => $type->id]);
        }
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });
    }

    private function article(array $o = []): NewsArticle
    {
        return NewsArticle::create($o + ['title' => 'Noticia de teste', 'slug' => 'noticia-teste', 'content' => '<p>Texto</p>', 'summary' => 'Resumo', 'status' => 'Publicado', 'published_at' => now()->subDay()]);
    }

    /** Caminhos públicos sem registo CMS de SEO (nome da rota => caminho). */
    private function publicPaths(): array
    {
        V3Vehicle::unguard();
        V3Vehicle::create(['reference' => 'IZ-1', 'brand' => 'Audi', 'model' => 'A3', 'show_online' => true]);
        V3Vehicle::reguard();
        $this->article(['subtitle' => 'Subtitulo com <strong>HTML</strong> para a noticia.']);

        return [
            'frontend.home' => '/',
            'frontend.import' => '/importacao',
            'frontend.legalization' => '/legalizacao',
            'frontend.consignment' => '/consignacao',
            'frontend.trade-in' => '/retomas',
            'frontend.selling' => '/venda',
            'frontend.cost-simulator' => '/simulador-custos',
            'vehicles.list' => '/viaturas',
            'vehicles.details' => '/viaturas/audi/a3/IZ-1',
            'frontend.news' => '/noticias',
            'frontend.form-import' => '/formulario-importacao',
            'consignment.evaluation' => '/consignacao/avaliacao',
            'frontend.privacy' => '/politica-privacidade',
            'frontend.terms' => '/termos-condicoes',
            'public.angariador.landing' => '/seja-angariador',
            'public.angariador.register' => '/registo-angariador',
            'frontend.coming-soon' => '/brevemente',
        ];
    }

    private function headOf(string $html): array
    {
        preg_match('#<title>(.*?)</title>#s', $html, $t);
        $meta = fn (string $attr, string $key) => preg_match('#<meta '.$attr.'="'.preg_quote($key, '#').'"\s+content="([^"]*)"#', $html, $m) ? html_entity_decode($m[1]) : null;

        return [
            'title' => isset($t[1]) ? html_entity_decode($t[1]) : null,
            'description' => $meta('name', 'description'),
            'og_image' => $meta('property', 'og:image'),
            'tw_image' => $meta('name', 'twitter:image'),
        ];
    }

    private function fetch(array $paths): array
    {
        $out = [];
        foreach ($paths as $name => $path) {
            $res = $this->get($path);
            $res->assertOk();
            $out[$name] = $this->headOf($res->getContent());
        }

        return $out;
    }

    public function test_every_public_page_has_unique_title_and_description_within_limits(): void
    {
        $pages = $this->fetch($this->publicPaths());

        foreach ($pages as $name => $h) {
            $this->assertNotEmpty($h['title'], $name);
            $this->assertLessThanOrEqual(60, mb_strlen($h['title']), "$name título: {$h['title']}");
            $this->assertSame(1, substr_count(mb_strtolower($h['title']), 'izzycar'), "$name marca duplicada: {$h['title']}");
            $this->assertNotEmpty($h['description'], $name);
            if ($name === 'frontend.news') {
                continue; // descrição própria do NewsController (131 caracteres), fixada por IzNewsTest; a reserva de lang não aparece
            }
            if ($name === 'vehicles.details') {
                continue; // descrição montada com os dados da viatura (ano, km, preço): a do fixture é mínima
            }
            $len = mb_strlen($h['description']);
            $this->assertGreaterThanOrEqual(140, $len, "$name descrição curta ($len): {$h['description']}");
            $this->assertLessThanOrEqual(160, $len, "$name descrição longa ($len): {$h['description']}");
        }
        $this->assertSame(count($pages), count(array_unique(array_column($pages, 'title'))), 'títulos repetidos');
        $this->assertSame(count($pages), count(array_unique(array_column($pages, 'description'))), 'descrições repetidas');
    }

    public function test_every_public_page_has_an_absolute_og_image(): void
    {
        foreach ($this->fetch($this->publicPaths()) as $name => $h) {
            if ($name === 'vehicles.details') {
                // og:image com asset() (caracterizado em IzVehicleDetailTest): só tem de existir, o host vem de ASSET_URL
                $this->assertNotEmpty($h['og_image'], $name);

                continue;
            }
            $this->assertMatchesRegularExpression('#^https?://[^/]+/.+#', (string) $h['og_image'], "$name og:image");
            $this->assertMatchesRegularExpression('#^https?://[^/]+/.+#', (string) $h['tw_image'], "$name twitter:image");
        }
    }

    public function test_cost_simulator_result_page_has_fallback_title_and_description(): void
    {
        $client = Client::create(['name' => 'Maria', 'email' => 'm@x.pt', 'phone' => '936215487', 'origin' => 'Simulador de Custos', 'is_lead' => true, 'lead_source' => 'simulador']);
        $sim = CostSimulator::create([
            'client_id' => $client->id, 'brand' => 'BMW', 'model' => 'Série 3', 'car_value' => 30000, 'isv_cost' => 1, 'commission_cost' => 1,
            'inspection_commission_cost' => 1, 'transport' => 1, 'ipo_cost' => 1, 'imt_cost' => 1, 'registration_cost' => 1, 'plates_cost' => 1,
            'total_cost' => 8, 'isv_table' => '<table></table>', 'token' => 'tok-'.str_repeat('a', 44),
        ]);
        $h = $this->headOf($this->get(route('frontend.cost-simulator.result', $sim->token))->getContent());

        $this->assertLessThanOrEqual(60, mb_strlen($h['title']));
        $this->assertSame(1, substr_count(mb_strtolower($h['title']), 'izzycar'));
        $this->assertGreaterThanOrEqual(140, mb_strlen($h['description']));
        $this->assertLessThanOrEqual(160, mb_strlen($h['description']));
        $this->assertNotEmpty($h['og_image']);
    }

    public function test_news_article_title_has_a_single_brand_and_empty_description_falls_back(): void
    {
        $this->article(['title' => 'Sem descricao', 'slug' => 'sem-descricao', 'subtitle' => null, 'seo_description' => null]);
        $h = $this->headOf($this->get('/noticias/sem-descricao')->getContent());

        $this->assertSame('Sem descricao | Izzycar', $h['title']);
        $this->assertSame(__('seo.pages.frontend.news-details.description'), $h['description']);
    }

    public function test_news_article_subtitle_html_is_stripped_for_the_description(): void
    {
        $this->article(['subtitle' => '<p>Subtitulo <strong>com</strong> HTML &amp; entidades</p>', 'seo_description' => null]);
        $h = $this->headOf($this->get('/noticias/noticia-teste')->getContent());

        $this->assertSame('Subtitulo com HTML & entidades', $h['description']);
    }

    public function test_news_article_with_cms_title_and_description_keeps_them_byte_for_byte(): void
    {
        $long = 'Um título de CMS bastante comprido que ultrapassa claramente os sessenta caracteres | Izzycar';
        $this->article(['seo_title' => $long, 'seo_description' => 'Descrição do CMS.', 'subtitle' => 'Outro']);
        $h = $this->headOf($this->get('/noticias/noticia-teste')->getContent());

        $this->assertSame($long, $h['title']);
        $this->assertSame('Descrição do CMS.', $h['description']);
    }

    public function test_news_article_title_longer_than_sixty_is_truncated_at_a_word_boundary_keeping_the_brand(): void
    {
        $this->article(['title' => 'Quanto custa importar um carro da Alemanha para Portugal em 2026 com todos os impostos', 'seo_title' => null]);
        $h = $this->headOf($this->get('/noticias/noticia-teste')->getContent());

        $this->assertLessThanOrEqual(60, mb_strlen($h['title']));
        $this->assertStringEndsWith('… | Izzycar', $h['title']);
        $this->assertStringStartsWith('Quanto custa importar um carro', $h['title']);
    }

    // ── Componente ─────────────────────────────────────────────────────────

    public function test_component_appends_brand_once_and_never_duplicates_it(): void
    {
        $this->assertStringContainsString('<title>Importação | Izzycar</title>', Blade::render('<x-iz.seo title="Importação" description="d" />'));
        $this->assertStringContainsString('<title>Importação | Izzycar</title>', Blade::render('<x-iz.seo title="Importação | Izzycar" description="d" />'));
        $this->assertStringContainsString('<title>Importação | Izzycar</title>', Blade::render('<x-iz.seo title="Importação | Izzycar | Izzycar" description="d" />'));
    }

    public function test_truncation_keeps_multibyte_letters_intact(): void
    {
        foreach (['À', 'Ó', 'Ô', 'Ã', 'É'] as $letter) {
            $html = Blade::render('<x-iz.seo :title="$t" description="d" />', ['t' => "Guia para comprar carros usados vendidos $letter consignação em Portugal"]);
            preg_match('#<title>(.*?)</title>#s', $html, $m);
            $title = html_entity_decode($m[1]);

            $this->assertTrue(mb_check_encoding($title, 'UTF-8'), $letter);
            $this->assertStringNotContainsString("\u{FFFD}", $title, $letter);
            $this->assertSame("Guia para comprar carros usados vendidos {$letter}… | Izzycar", $title);
        }
    }

    public function test_truncation_drops_a_trailing_dash_before_the_ellipsis(): void
    {
        $html = Blade::render('<x-iz.seo :title="$t" description="d" />', ['t' => 'Guia para comprar carros usados vendidos — consignação em Portugal']);

        $this->assertStringContainsString('<title>Guia para comprar carros usados vendidos… | Izzycar</title>', $html);
    }

    public function test_brand_inside_the_title_does_not_suppress_the_suffix(): void
    {
        $this->assertStringContainsString('<title>Como a Izzycar importa carros | Izzycar</title>', Blade::render('<x-iz.seo title="Como a Izzycar importa carros" description="d" />'));
        $this->assertStringContainsString('<title>Título | Izzycar</title>', Blade::render('<x-iz.seo title="Título | Izzycar" description="d" />'));
        $this->assertStringContainsString('<title>Título - Izzycar</title>', Blade::render('<x-iz.seo title="Título - Izzycar" description="d" />'));
        $this->assertStringContainsString('<title>Izzycar — Importação</title>', Blade::render('<x-iz.seo title="Izzycar — Importação" description="d" />'));
    }

    public function test_news_twitter_and_og_titles_follow_the_composed_title(): void
    {
        $this->article(['title' => 'Sem seo title', 'slug' => 'sem-seo-title', 'seo_title' => null]);
        $html = $this->get('/noticias/sem-seo-title')->getContent();

        $this->assertSame('Sem seo title | Izzycar', $this->headOf($html)['title']);
        $this->assertMatchesRegularExpression('#name="twitter:title"\s+content="Sem seo title \| Izzycar"#', $html);
        $this->assertMatchesRegularExpression('#property="og:title"\s+content="Sem seo title"#', $html);
    }

    public function test_component_cms_title_is_never_truncated(): void
    {
        $long = 'Título de CMS muito comprido que passa dos sessenta caracteres sem nenhum problema';
        $seo = (object) ['title' => $long, 'meta_description' => ''];
        $html = Blade::render('<x-iz.seo :seo="$seo" :title="($seo->title ?? null) ?: \'X\'" />', ['seo' => $seo]);

        $this->assertStringContainsString('<title>'.$long.' | Izzycar</title>', $html);
    }

    public function test_component_empty_or_blank_description_falls_back_to_the_route_then_default(): void
    {
        $default = __('seo.default_description');
        foreach (['', '   '] as $blank) {
            $html = Blade::render('<x-iz.seo title="X" :description="$d" />', ['d' => $blank]);
            $this->assertSame($default, $this->headOf($html)['description']);
        }
        $this->assertSame($default, $this->headOf(Blade::render('<x-iz.seo title="X" />'))['description']);
    }

    public function test_component_without_title_uses_the_default_title(): void
    {
        $this->assertStringContainsString('<title>'.__('seo.default_title').'</title>', Blade::render('<x-iz.seo />'));
    }

    public function test_component_og_image_defaults_to_the_site_logo_and_explicit_image_wins(): void
    {
        $this->assertMatchesRegularExpression('#og:image"\s+content="https?://[^"]+/img/logo-simples\.png"#', Blade::render('<x-iz.seo title="X" />'));
        $this->assertMatchesRegularExpression('#og:image"\s+content="https?://[^"]+/img/x\.jpg"#', Blade::render('<x-iz.seo title="X" image="/img/x.jpg" />'));
    }

    public function test_hreflang_is_still_omitted_with_a_single_language(): void
    {
        $this->assertStringNotContainsString('hreflang', Blade::render('<x-iz.seo title="X" canonical="/importacao" />'));
    }

    // ── seo:audit sobre as páginas reais (fixture) ─────────────────────────

    public function test_seo_audit_reports_no_missing_or_duplicate_descriptions_and_no_long_titles(): void
    {
        $paths = array_values($this->publicPaths());
        Artisan::call('seo:audit', ['--json' => true, '--url' => $paths]);
        $out = json_decode(Artisan::output(), true);

        $this->assertIsArray($out);
        foreach ($out['pages'] as $p) {
            $this->assertNotContains('DESCRICAO_AUSENTE', $p['flags'], $p['url']);
            $this->assertNotContains('DESCRICAO_DUPLICADA', $p['flags'], $p['url']);
            $this->assertNotContains('TITULO_DUPLICADO', $p['flags'], $p['url']);
            $this->assertLessThanOrEqual(60, $p['title_length'], $p['url']);
            if (! str_contains($p['url'], '/IZ-1') && ! str_ends_with($p['url'], '/noticias')) { // ficha: descrição com dados da viatura; lista de notícias: texto do NewsController
                $this->assertGreaterThanOrEqual(140, $p['description_length'], $p['url']);
                $this->assertLessThanOrEqual(160, $p['description_length'], $p['url']);
            }
            $this->assertNotContains('OG_IMAGE_AUSENTE', $p['flags'], $p['url']);
        }
    }
}
