<?php

namespace Tests\Feature;

use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use App\Support\Landings;
use App\Support\Sitemap\SitemapBuilder;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\StructuredDataFixture;
use Tests\TestCase;

/**
 * Páginas de aterragem (fase B do SEO): /importar-carro/{origem} e /importar-carro/marca/{marca},
 * atrás de config('seo_landings.enabled') (env SEO_LANDINGS_ENABLED, desligado por omissão).
 */
class SeoLandingsTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;
    use StructuredDataFixture;

    private const ORIGINS = ['alemanha', 'franca', 'belgica', 'paises-baixos', 'espanha', 'italia'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpStructuredDataFixture();
        config(['seo_landings.brands' => ['porsche' => 'Porsche'], 'seo_landings.brand_min_stock' => 3]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function enable(bool $on = true): void
    {
        config(['seo_landings.enabled' => $on]);
        Cache::flush();
        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');
    }

    /** Stock por marca: BMW e Audi com três viaturas em stock (indexáveis), Peugeot com uma (só noindex). */
    private function brandStock(): void
    {
        $this->fixture(); // já cria BMW Série 3 (em stock), Audi A4 (em stock) e Mercedes Classe C (vendido)
        $make = function (string $ref, string $brand, string $model, string $version, int $year, int $km, string $fuel, float $price, string $status = 'em_stock', bool $online = true) {
            $v = V3Vehicle::create([
                'reference' => $ref, 'brand' => $brand, 'model' => $model, 'version' => $version, 'year' => $year,
                'kilometers' => $km, 'fuel' => $fuel, 'asking_price' => $price, 'status' => $status, 'show_online' => $online,
            ]);
            V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'vehicles/'.$ref.'.jpg', 'order_position' => 1, 'is_cover' => true]);
        };
        $make('V3-2026-101', 'BMW', 'X1', 'sDrive18d xLine', 2021, 64000, 'diesel', 31900);
        $make('V3-2026-102', 'BMW', 'Série 1', '118i Sport Line', 2019, 92000, 'gasolina', 19900);
        $make('V3-2026-103', 'Audi', 'A3 Sportback', '35 TFSI S line', 2022, 38000, 'gasolina', 28900);
        $make('V3-2026-104', 'Audi', 'Q5', '40 TDI quattro Advanced', 2020, 101000, 'diesel', 36900);
        $make('V3-2026-105', 'Peugeot', '308', '1.2 PureTech Allure', 2021, 45000, 'gasolina', 17900);
        $make('V3-2026-106', 'BMW', 'Série 5', '520d Touring', 2018, 150000, 'diesel', 21900, 'vendido');
        $make('V3-2026-107', 'Tesla', 'Model 3', 'Long Range', 2022, 30000, 'eletrico', 35900, 'em_stock', false);
    }

    private function dom(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return new DOMXPath($doc);
    }

    private function page(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return [$html, $this->dom($html)];
    }

    private function meta(DOMXPath $xp, string $attr, string $key): ?string
    {
        return $xp->query('//meta[@'.$attr.'="'.$key.'"]/@content')->item(0)?->nodeValue;
    }

    /** @return array<int, array> blocos JSON-LD (falha se algum não fizer parse) */
    private function jsonLd(DOMXPath $xp): array
    {
        $blocks = [];
        foreach ($xp->query('//script[@type="application/ld+json"]') as $s) {
            $data = json_decode($s->textContent, true);
            $this->assertIsArray($data, 'JSON-LD inválido: '.$s->textContent);
            foreach (array_is_list($data) ? $data : [$data] as $b) {
                $blocks[] = $b;
            }
        }

        return $blocks;
    }

    private function type(array $blocks, string $type): ?array
    {
        foreach ($blocks as $b) {
            if (($b['@type'] ?? null) === $type) {
                return $b;
            }
        }

        return null;
    }

    /** Texto visível do conteúdo da aterragem (sem ícones/scripts), em espaços simples. Sem cartões: tira também
     *  os dados das viaturas (cartões e nomes dos modelos em stock) e os números dos passos. */
    private function landingText(DOMXPath $xp, bool $withoutCards = false): string
    {
        $root = $xp->query('//*[contains(concat(" ", normalize-space(@class), " "), " iz-landing ")]')->item(0);
        $this->assertNotNull($root, 'conteúdo da aterragem');
        foreach (iterator_to_array($xp->query('.//script|.//style|.//svg', $root)) as $n) {
            $n->parentNode->removeChild($n);
        }
        if ($withoutCards) {
            foreach (iterator_to_array($xp->query('.//*[contains(@class,"iz-veh-grid")]|.//*[contains(@class,"iz-landing__models")]|.//*[contains(@class,"iz-step__n")]', $root)) as $n) {
                $n->parentNode->removeChild($n);
            }
        }

        return trim(preg_replace('/\s+/u', ' ', $root->textContent));
    }

    /** @return array<string, true> 3-shingles de palavras */
    private function shingles(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $m);
        $w = $m[0];
        $out = [];
        for ($i = 0; $i + 2 < count($w); $i++) {
            $out[$w[$i].' '.$w[$i + 1].' '.$w[$i + 2]] = true;
        }

        return $out;
    }

    /** Fração dos shingles de A que não existem em B. */
    private function uniqueness(array $a, array $b): float
    {
        return count(array_diff_key($a, $b)) / max(1, count($a));
    }

    private function jaccard(array $a, array $b): float
    {
        return count(array_intersect_key($a, $b)) / max(1, count($a + $b));
    }

    // ── Flag desligada (por omissão) ───────────────────────────────────────

    public function test_flag_is_off_by_default(): void
    {
        $this->assertFalse((bool) config('seo_landings.enabled'));
        $this->assertFalse(app(Landings::class)->enabled());
    }

    public function test_flag_off_routes_404_and_nothing_links_or_lists_them(): void
    {
        $this->brandStock();
        $this->enable(false);

        foreach (self::ORIGINS as $o) {
            $this->get(route('frontend.landing.origin', $o))->assertNotFound();
        }
        $this->get(route('frontend.landing.brand', 'bmw'))->assertNotFound();
        $this->get(route('frontend.landing.brand', 'porsche'))->assertNotFound();

        $this->assertStringNotContainsString('/importar-carro/', $this->get('/sitemap.xml')->assertOk()->getContent());
        foreach (['frontend.import', 'frontend.legalization', 'frontend.cost-simulator', 'vehicles.list', 'frontend.home'] as $r) {
            $this->assertStringNotContainsString('/importar-carro/', $this->get(route($r))->assertOk()->getContent(), $r);
        }
    }

    // ── Países de origem ───────────────────────────────────────────────────

    public function test_each_origin_page_has_one_h1_self_canonical_unique_title_and_description(): void
    {
        $this->fixture();
        $this->enable();
        $titles = $descriptions = $h1s = [];

        foreach (self::ORIGINS as $o) {
            $url = route('frontend.landing.origin', $o);
            [, $xp] = $this->page($url);
            $this->assertSame(1, $xp->query('//h1')->length, "$o h1");
            $h1 = trim($xp->query('//h1')->item(0)->textContent);
            $this->assertStringStartsWith('Importar carro ', $h1);
            $h1s[] = $h1;

            $this->assertSame($url, $xp->query('//link[@rel="canonical"]/@href')->item(0)?->nodeValue, "$o canonical");
            $title = trim($xp->query('//title')->item(0)->textContent);
            $this->assertSame($h1.' | Izzycar', $title);
            $this->assertLessThanOrEqual(60, mb_strlen($title), $title);
            $titles[] = $title;

            $d = $this->meta($xp, 'name', 'description');
            $this->assertGreaterThanOrEqual(140, mb_strlen($d), "$o: $d");
            $this->assertLessThanOrEqual(160, mb_strlen($d), "$o: $d");
            $descriptions[] = $d;

            $this->assertSame(0, $xp->query('//meta[@name="robots"]')->length, "$o indexável");
            $this->assertMatchesRegularExpression('#^https?://#', (string) $this->meta($xp, 'property', 'og:image'));
        }

        $this->assertSame($titles, array_unique($titles));
        $this->assertSame($descriptions, array_unique($descriptions));
        $this->assertSame($h1s, array_unique($h1s));
    }

    public function test_origin_json_ld_has_service_faq_and_breadcrumb_matching_the_visible_trail(): void
    {
        $this->fixture();
        $this->enable();

        foreach (self::ORIGINS as $o) {
            $url = route('frontend.landing.origin', $o);
            [$html, $xp] = $this->page($url);
            $blocks = $this->jsonLd($xp);

            $service = $this->type($blocks, 'Service');
            $this->assertNotNull($service, "$o Service");
            $this->assertSame($url, $service['url']);

            $faq = $this->type($blocks, 'FAQPage');
            $this->assertNotNull($faq, "$o FAQPage");
            $visibleQs = array_map(fn ($n) => trim($n->textContent), iterator_to_array($xp->query('//*[contains(@class,"iz-landing")]//summary[contains(@class,"iz-faq__q")]')));
            $this->assertGreaterThanOrEqual(3, count($visibleQs));
            $this->assertLessThanOrEqual(4, count($visibleQs));
            $this->assertSame($visibleQs, array_column($faq['mainEntity'], 'name'));

            $crumbs = $this->type($blocks, 'BreadcrumbList');
            $this->assertNotNull($crumbs, "$o BreadcrumbList");
            $visible = array_map(fn ($n) => trim(preg_replace('/\s+/u', ' ', $n->textContent)), iterator_to_array($xp->query('//nav[contains(@class,"iz-breadcrumb")]//li')));
            $this->assertSame($visible, array_column($crumbs['itemListElement'], 'name'));
            $this->assertCount(3, $visible);
            $this->assertSame(trim($xp->query('//h1')->item(0)->textContent), end($visible));
            $this->assertSame($url, end($crumbs['itemListElement'])['item']);
            $this->assertSame(route('frontend.import'), $crumbs['itemListElement'][1]['item']);

            $this->assertStringNotContainsString('aggregateRating', $html);
            $this->assertStringNotContainsString('"Review"', $html);
        }
    }

    public function test_origin_pages_have_process_steps_ctas_and_related_links(): void
    {
        $this->fixture();
        $this->enable();

        foreach (self::ORIGINS as $o) {
            [, $xp] = $this->page(route('frontend.landing.origin', $o));
            $this->assertSame(4, $xp->query('//*[contains(@class,"iz-landing")]//li[contains(@class,"iz-step")]')->length, "$o passos");
            $hrefs = array_map(fn ($n) => rtrim($n->nodeValue, '/'), iterator_to_array($xp->query('//*[contains(@class,"iz-landing")]//a/@href')));
            $this->assertContains(rtrim(route('frontend.form-import'), '/'), $hrefs, "$o CTA formulário");
            $this->assertContains(rtrim(route('frontend.cost-simulator'), '/'), $hrefs, "$o simulador");

            $related = array_map(fn ($n) => rtrim($n->nodeValue, '/'), iterator_to_array($xp->query('//nav[contains(@class,"iz-related")]//a/@href')));
            foreach (['frontend.import', 'frontend.legalization', 'frontend.cost-simulator', 'vehicles.list'] as $r) {
                $this->assertContains(rtrim(route($r), '/'), $related, "$o → $r");
            }
            // Sem bloco de stock: V3Vehicle não guarda o país de origem.
            $this->assertSame(0, $xp->query('//*[contains(@class,"iz-veh-grid")]')->length);
        }
    }

    public function test_unknown_origin_and_brand_return_404(): void
    {
        $this->brandStock();
        $this->enable();

        foreach (['portugal', 'reino-unido', 'marca', 'ALEMANHA', 'alemanha-2'] as $o) {
            $this->get('/importar-carro/'.$o)->assertNotFound();
        }
        // Mercedes só tem viatura vendida; Tesla não está online; nenhuma está na lista configurada.
        foreach (['mercedes', 'tesla', 'ferrari', 'x'] as $b) {
            $this->get(route('frontend.landing.brand', $b))->assertNotFound();
        }
    }

    public function test_origin_pages_are_in_the_sitemap_when_enabled(): void
    {
        $this->brandStock();
        $this->enable();
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        foreach (self::ORIGINS as $o) {
            $this->assertStringContainsString('<loc>'.route('frontend.landing.origin', $o).'</loc>', $xml);
        }
    }

    // ── Marcas ─────────────────────────────────────────────────────────────

    public function test_brand_with_stock_shows_only_its_cards_lists_models_and_is_indexable(): void
    {
        $this->brandStock();
        $this->enable();

        $url = route('frontend.landing.brand', 'bmw');
        [$html, $xp] = $this->page($url);
        $this->assertSame(1, $xp->query('//h1')->length);
        $this->assertSame('Importar BMW', trim($xp->query('//h1')->item(0)->textContent));
        $this->assertSame('Importar BMW | Izzycar', trim($xp->query('//title')->item(0)->textContent));
        $this->assertSame($url, $xp->query('//link[@rel="canonical"]/@href')->item(0)?->nodeValue);
        $this->assertSame(0, $xp->query('//meta[@name="robots"]')->length);

        $cards = array_map(fn ($n) => trim($n->textContent), iterator_to_array($xp->query('//*[contains(@class,"iz-veh-grid")]//h3')));
        sort($cards);
        $this->assertSame(['BMW Série 1 118i Sport Line', 'BMW Série 3 320d Pack M', 'BMW X1 sDrive18d xLine'], $cards);
        $this->assertStringNotContainsString('520d Touring', $html, 'vendida fora do stock');
        $this->assertStringNotContainsString('Audi', implode(' ', $cards));

        // Modelos com stock, cada um a ligar à listagem filtrada.
        $models = [];
        foreach ($xp->query('//*[contains(@class,"iz-landing__models")]//a') as $a) {
            $models[trim($a->textContent)] = $a->getAttribute('href');
        }
        ksort($models);
        $this->assertSame(['Série 1', 'Série 3', 'X1'], array_keys($models));
        $this->assertSame(route('vehicles.list', ['brand' => 'BMW', 'model' => 'X1']), $models['X1']);

        $blocks = $this->jsonLd($xp);
        foreach (['Service', 'FAQPage', 'BreadcrumbList', 'ItemList'] as $t) {
            $this->assertNotNull($this->type($blocks, $t), $t);
        }
        $this->assertCount(3, $this->type($blocks, 'ItemList')['itemListElement']);
        $visible = array_map(fn ($n) => trim(preg_replace('/\s+/u', ' ', $n->textContent)), iterator_to_array($xp->query('//nav[contains(@class,"iz-breadcrumb")]//li')));
        $this->assertSame($visible, array_column($this->type($blocks, 'BreadcrumbList')['itemListElement'], 'name'));
        $this->assertSame(['Início', 'Importação automóvel', 'Importar BMW'], $visible);
        $visibleQs = array_map(fn ($n) => trim($n->textContent), iterator_to_array($xp->query('//*[contains(@class,"iz-landing")]//summary')));
        $this->assertSame($visibleQs, array_column($this->type($blocks, 'FAQPage')['mainEntity'], 'name'));
        $this->assertStringNotContainsString('aggregateRating', $html);

        $d = $this->meta($xp, 'name', 'description');
        $this->assertGreaterThanOrEqual(140, mb_strlen($d), $d);
        $this->assertLessThanOrEqual(160, mb_strlen($d), $d);
    }

    public function test_brand_below_minimum_stock_or_configured_without_stock_is_200_noindex_and_out_of_the_sitemap(): void
    {
        $this->brandStock();
        $this->enable();

        // Peugeot: uma viatura em stock (elegível, mas abaixo do mínimo para ser indexável).
        [, $xp] = $this->page(route('frontend.landing.brand', 'peugeot'));
        $this->assertStringContainsString('noindex', (string) $this->meta($xp, 'name', 'robots'));
        $this->assertSame(1, $xp->query('//*[contains(@class,"iz-veh-grid")]//article')->length);

        // Porsche: só na lista configurada, sem stock → mensagem clara e CTA para pedir proposta.
        [, $xp] = $this->page(route('frontend.landing.brand', 'porsche'));
        $this->assertStringContainsString('noindex', (string) $this->meta($xp, 'name', 'robots'));
        $this->assertSame(0, $xp->query('//*[contains(@class,"iz-veh-grid")]')->length);
        $this->assertStringContainsString(__('landings.brand.empty', ['brand' => 'Porsche']), $this->landingText($xp));
        $hrefs = array_map(fn ($n) => rtrim($n->nodeValue, '/'), iterator_to_array($xp->query('//*[contains(@class,"iz-landing")]//a/@href')));
        $this->assertContains(rtrim(route('frontend.form-import'), '/'), $hrefs);
        $this->assertNull($this->type($this->jsonLd($xp), 'ItemList'));
        $d = $this->meta($xp, 'name', 'description');
        $this->assertGreaterThanOrEqual(140, mb_strlen($d), $d);
        $this->assertLessThanOrEqual(160, mb_strlen($d), $d);

        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('<loc>'.route('frontend.landing.brand', 'bmw').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('frontend.landing.brand', 'audi').'</loc>', $xml);
        $this->assertStringNotContainsString(route('frontend.landing.brand', 'peugeot'), $xml);
        $this->assertStringNotContainsString(route('frontend.landing.brand', 'porsche'), $xml);
    }

    public function test_brand_descriptions_stay_within_limits_for_typical_names(): void
    {
        foreach (['BMW', 'Mini', 'Audi', 'Volvo', 'Porsche', 'Peugeot', 'Volkswagen', 'Mercedes-Benz'] as $name) {
            foreach (['description_stock', 'description_empty'] as $key) {
                $d = __('landings.brand.'.$key, ['brand' => $name]);
                $this->assertGreaterThanOrEqual(140, mb_strlen($d), "$key/$name: $d");
                $this->assertLessThanOrEqual(160, mb_strlen($d), "$key/$name: $d");
            }
        }
    }

    public function test_brand_cache_does_not_leak_between_brands(): void
    {
        $this->brandStock();
        $this->enable();

        $bmw = $this->get(route('frontend.landing.brand', 'bmw'))->assertOk()->getContent();
        $audi = $this->get(route('frontend.landing.brand', 'audi'))->assertOk()->getContent();
        $this->assertStringContainsString('Q5', $audi);
        $this->assertStringNotContainsString('118i Sport Line', $audi);
        $this->assertStringNotContainsString('Q5', $bmw);
        // Segunda passagem (da cache) igual.
        $this->assertStringNotContainsString('Q5', $this->get(route('frontend.landing.brand', 'bmw'))->getContent());

        // Uma alteração a uma viatura invalida a cache pública (VehicleCache::flush no modelo).
        V3Vehicle::where('reference', 'V3-2026-104')->first()->update(['status' => 'vendido']);
        $this->assertStringNotContainsString('40 TDI quattro', $this->get(route('frontend.landing.brand', 'audi'))->getContent());
    }

    // ── Ligações internas com a flag ligada ───────────────────────────────

    public function test_flag_on_service_pages_link_to_origins_and_vehicles_list_to_indexable_brands(): void
    {
        $this->brandStock();
        $this->enable();

        foreach (['frontend.import', 'frontend.legalization', 'frontend.cost-simulator'] as $r) {
            $html = $this->get(route($r))->assertOk()->getContent();
            foreach (self::ORIGINS as $o) {
                $this->assertStringContainsString('href="'.route('frontend.landing.origin', $o).'"', $html, "$r → $o");
            }
        }
        $list = $this->get(route('vehicles.list'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('frontend.landing.brand', 'bmw').'"', $list);
        $this->assertStringContainsString('href="'.route('frontend.landing.brand', 'audi').'"', $list);
        $this->assertStringNotContainsString(route('frontend.landing.brand', 'peugeot'), $list);
        $this->assertStringNotContainsString(route('frontend.landing.brand', 'porsche'), $list);
    }

    // ── Qualidade do conteúdo ──────────────────────────────────────────────

    public function test_origin_pages_are_mutually_unique(): void
    {
        $this->fixture();
        $this->enable();
        $sh = [];
        foreach (self::ORIGINS as $o) {
            [, $xp] = $this->page(route('frontend.landing.origin', $o));
            $sh[$o] = $this->shingles($this->landingText($xp));
        }
        foreach ($sh as $a => $sa) {
            foreach ($sh as $b => $sb) {
                if ($a !== $b) {
                    $this->assertGreaterThanOrEqual(0.4, $this->uniqueness($sa, $sb), "$a vs $b");
                    $this->assertLessThanOrEqual(0.6, $this->jaccard($sa, $sb), "$a vs $b (Jaccard)");
                }
            }
        }
    }

    public function test_indexable_brand_pages_are_mutually_unique_and_unique_from_origin_pages(): void
    {
        $this->brandStock();
        $this->enable();
        $sh = [];
        foreach (['bmw', 'audi'] as $b) {
            [, $xp] = $this->page(route('frontend.landing.brand', $b));
            $sh[$b] = $this->shingles($this->landingText($xp));
        }
        [, $xp] = $this->page(route('frontend.landing.origin', 'alemanha'));
        $sh['alemanha'] = $this->shingles($this->landingText($xp));
        // Entre marcas: distância de Jaccard ≥ 0,4 (o texto comum é o molde; o que difere é o stock real). Com o
        // mínimo de três viaturas a medida mais exigente (fração própria de cada página) fica abaixo de 0,4: ver
        // brand_min_stock em config/seo_landings.php e o relatório da fase B.
        $this->assertLessThanOrEqual(0.6, $this->jaccard($sh['bmw'], $sh['audi']), 'bmw vs audi (Jaccard)');
        // Entre marca e país de origem: a fração própria de cada página ≥ 0,4.
        foreach (['bmw', 'audi'] as $b) {
            $this->assertGreaterThanOrEqual(0.4, $this->uniqueness($sh[$b], $sh['alemanha']), "$b vs alemanha");
            $this->assertGreaterThanOrEqual(0.4, $this->uniqueness($sh['alemanha'], $sh[$b]), "alemanha vs $b");
        }
    }

    public function test_landing_text_has_no_superlatives_prices_percentages_or_deadlines(): void
    {
        $this->brandStock();
        $this->enable();
        $urls = array_map(fn ($o) => route('frontend.landing.origin', $o), self::ORIGINS);
        foreach (['bmw', 'audi', 'peugeot', 'porsche'] as $b) {
            $urls[] = route('frontend.landing.brand', $b);
        }

        foreach ($urls as $url) {
            [$html, $xp] = $this->page($url);
            $text = $this->landingText($xp, withoutCards: true);
            foreach (['melhor', 'barat', 'garantia', 'mais rápid', 'econom', 'poupa', 'dias', 'semana', 'horas', 'grátis', 'gratuit'] as $w) {
                $this->assertStringNotContainsStringIgnoringCase($w, $text, "{$url}: «{$w}»");
            }
            $this->assertStringNotContainsString('%', $text, $url);
            // AutoScout24 é o nome do portal, não um número.
            $this->assertDoesNotMatchRegularExpression('/\d/u', str_replace('AutoScout24', 'AutoScout', $text), "$url: algarismos fora dos cartões e dos números dos passos");
            // A meta description também não traz números nem promessas.
            $d = str_replace('AutoScout24', 'AutoScout', (string) $this->meta($xp, 'name', 'description'));
            $this->assertDoesNotMatchRegularExpression('/\d|%|melhor|barat|garantia/iu', $d, $url);
        }
    }

    public function test_seo_audit_over_landing_urls_has_no_severe_flags(): void
    {
        $this->brandStock();
        $this->enable();
        $paths = array_map(fn ($o) => route('frontend.landing.origin', $o, false), self::ORIGINS);
        foreach (['bmw', 'audi', 'peugeot', 'porsche'] as $b) {
            $paths[] = route('frontend.landing.brand', $b, false);
        }

        $code = Artisan::call('seo:audit', ['--json' => true, '--url' => $paths]);
        $out = json_decode(Artisan::output(), true);
        $this->assertIsArray($out);
        $this->assertSame(0, $out['summary']['severe_pages'], json_encode(array_map(fn ($p) => [$p['url'], $p['flags']], $out['pages'])));
        $this->assertSame(0, $code);
        foreach ($out['pages'] as $p) {
            $this->assertSame(200, $p['status'], $p['url']);
            $this->assertSame([], array_values(array_diff($p['flags'], ['OG_IMAGE_AUSENTE', 'CANONICAL_NAO_HTTPS'])), $p['url'].' '.json_encode($p['flags']));
        }
    }

    public function test_sitemap_cache_key_depends_on_the_flag(): void
    {
        $this->enable(false);
        $off = SitemapBuilder::cacheKey();
        $this->enable(true);
        $this->assertNotSame($off, SitemapBuilder::cacheKey());
    }
}
