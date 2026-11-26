<?php

namespace Tests\Feature;

use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use App\Support\SeoTitle;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Carbon;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\StructuredDataFixture;
use Tests\TestCase;

/** SEO on-page: ligações relacionadas, título composto, imagens de partilha absolutas, canonical da listagem e alt. */
class SeoOnPageTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;
    use StructuredDataFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpStructuredDataFixture();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function dom(string $url): DOMXPath
    {
        $html = $this->get($url)->assertOk()->getContent();
        $doc = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return new DOMXPath($doc);
    }

    private function meta(DOMXPath $xp, string $attr, string $key): ?string
    {
        $n = $xp->query('//meta[@'.$attr.'="'.$key.'"]/@content')->item(0);

        return $n?->nodeValue;
    }

    /** @return string[] hrefs do bloco de ligações relacionadas */
    private function related(DOMXPath $xp): array
    {
        $out = [];
        foreach ($xp->query('//nav[contains(@class,"iz-related")]//a/@href') as $h) {
            $out[] = rtrim($h->nodeValue, '/');
        }

        return $out;
    }

    // ── 1. Ligações relacionadas ───────────────────────────────────────────

    public function test_service_pages_have_related_links_to_the_other_public_services_and_never_to_self(): void
    {
        $this->fixture();
        $targets = [
            'frontend.import' => ['frontend.legalization', 'frontend.cost-simulator', 'vehicles.list', 'frontend.consignment'],
            'frontend.legalization' => ['frontend.import', 'frontend.cost-simulator', 'vehicles.list', 'frontend.consignment'],
            'frontend.consignment' => ['frontend.import', 'frontend.legalization', 'vehicles.list', 'frontend.cost-simulator'],
            'frontend.cost-simulator' => ['frontend.import', 'frontend.legalization', 'vehicles.list', 'frontend.consignment'],
        ];
        foreach ($targets as $page => $expected) {
            $xp = $this->dom(route($page));
            $links = $this->related($xp);
            $this->assertCount(count($expected), $links, "$page ligações relacionadas");
            foreach ($expected as $route) {
                $this->assertContains(rtrim(route($route), '/'), $links, "$page → $route");
            }
            $this->assertNotContains(rtrim(route($page), '/'), $links, "$page não liga a si própria");
            $this->assertSame(1, $xp->query('//nav[contains(@class,"iz-related")]')->length);
            $this->assertNotEmpty($xp->query('//nav[contains(@class,"iz-related")]/@aria-label')->item(0)?->nodeValue);
            $this->assertSame(count($links), count(array_unique($links)), "$page sem duplicados");
        }
    }

    public function test_related_links_never_point_to_retomas_or_venda_and_have_descriptive_anchors(): void
    {
        $this->fixture();
        foreach (['frontend.import', 'frontend.legalization', 'frontend.consignment', 'frontend.cost-simulator'] as $page) {
            $xp = $this->dom(route($page));
            $links = $this->related($xp);
            $this->assertNotContains(rtrim(route('frontend.trade-in'), '/'), $links);
            $this->assertNotContains(rtrim(route('frontend.selling'), '/'), $links);
            foreach ($xp->query('//nav[contains(@class,"iz-related")]//a') as $a) {
                $text = trim(preg_replace('/\s+/u', ' ', $a->textContent));
                $this->assertGreaterThanOrEqual(15, mb_strlen($text), "âncora curta: $text");
                $this->assertDoesNotMatchRegularExpression('/^(clique aqui|saiba mais|ver mais|aqui)$/iu', $text);
            }
        }
    }

    public function test_selling_page_has_no_related_links_block(): void
    {
        $this->fixture();
        $this->assertSame([], $this->related($this->dom(route('frontend.selling'))));
    }

    public function test_news_article_does_not_repeat_urls_already_linked_by_its_services_section(): void
    {
        $this->fixture();
        $xp = $this->dom(route('frontend.news-details', 'isv-custos'));
        $own = [];
        foreach ($xp->query('//main//a/@href') as $h) {
            $own[] = rtrim($h->nodeValue, '/');
        }
        // As ligações de serviço do artigo são as da secção do dono; um bloco extra, se existir, não pode repeti-las.
        $related = $this->related($xp);
        $services = array_map(fn ($r) => rtrim(route($r), '/'), ['frontend.import', 'frontend.legalization', 'vehicles.list']);
        foreach ($services as $s) {
            $this->assertContains($s, $own, 'artigo liga ao serviço');
        }
        $this->assertSame([], array_intersect($related, $services), 'sem duplicar a secção de serviços');
        $this->assertContains(rtrim(route('frontend.cost-simulator'), '/'), $own, 'o simulador continua ligado no artigo');
    }

    // ── 2. Título composto ─────────────────────────────────────────────────

    public function test_seo_title_pads_the_brand_once_and_truncates_only_non_cms_topics(): void
    {
        $this->assertSame('Importação | Izzycar', SeoTitle::compose('Importação'));
        $this->assertSame('Importação | Izzycar', SeoTitle::compose('Importação | Izzycar'));
        $this->assertSame('Importação | Izzycar', SeoTitle::compose('Importação | Izzycar | Izzycar'));
        $this->assertSame('Izzycar — Importação', SeoTitle::compose('Izzycar — Importação'));
        $this->assertSame('Como a Izzycar importa | Izzycar', SeoTitle::compose('Como a Izzycar importa'));
    }

    public function test_seo_title_is_multibyte_safe_and_capped_at_sixty(): void
    {
        $long = 'À Ótima Ôitava Ação Única de Legalização e Importação Automóvel da Alemanha';
        $t = SeoTitle::compose($long);
        $this->assertLessThanOrEqual(60, mb_strlen($t));
        $this->assertStringEndsWith('… | Izzycar', $t);
        $this->assertTrue(mb_check_encoding($t, 'UTF-8'));
        $this->assertStringStartsWith('À Ótima', $t);
    }

    public function test_seo_title_never_truncates_cms_titles(): void
    {
        $cms = str_repeat('Título longo do CMS ', 6);
        $this->assertSame(trim($cms).' | Izzycar', SeoTitle::compose($cms, true));
    }

    public function test_seo_title_keep_truncates_the_name_not_the_suffix(): void
    {
        $t = SeoTitle::compose('Audi A3 Sportback 35 TDI S line Black Edition Quattro Tiptronic 2021', false, 'Usado à Venda');
        $this->assertLessThanOrEqual(60, mb_strlen($t));
        $this->assertStringStartsWith('Audi A3', $t);
        $this->assertStringEndsWith('… Usado à Venda | Izzycar', $t);
        $this->assertSame('BMW Série 3 320d Pack M 2020 Usado à Venda | Izzycar', SeoTitle::compose('BMW Série 3 320d Pack M 2020', false, 'Usado à Venda'));
    }

    public function test_vehicle_detail_title_is_capped_for_long_names_and_unchanged_for_short_ones(): void
    {
        $this->fixture();
        V3Vehicle::unguard();
        V3Vehicle::create([
            'reference' => 'V3-LONG', 'brand' => 'Mercedes-Benz', 'model' => 'Classe C', 'version' => '220 d AMG Line Night Package Plus 4MATIC 9G-Tronic',
            'year' => 2022, 'asking_price' => 40000, 'status' => 'em_stock', 'show_online' => true,
        ]);
        V3Vehicle::reguard();

        $short = $this->dom(route('vehicles.details', ['brand' => 'bmw', 'model' => 'serie-3', 'id' => 'V3-2026-042']));
        $this->assertSame('BMW Série 3 320d Pack M 2020 Usado à Venda | Izzycar', trim($short->query('//head/title')->item(0)->textContent));

        $long = $this->dom(route('vehicles.details', ['brand' => 'mercedes-benz', 'model' => 'classe-c', 'id' => 'V3-LONG']));
        $title = trim($long->query('//head/title')->item(0)->textContent);
        $this->assertLessThanOrEqual(60, mb_strlen($title));
        $this->assertStringStartsWith('Mercedes-Benz Classe C', $title);
        $this->assertStringEndsWith('Usado à Venda | Izzycar', $title);
    }

    public function test_vehicles_list_title_goes_through_the_composer(): void
    {
        $this->fixture();
        $t = trim($this->dom(route('vehicles.list'))->query('//head/title')->item(0)->textContent);
        $this->assertSame(SeoTitle::compose(__('vehicles.seo.title')), $t);
        $this->assertSame(1, substr_count(mb_strtolower($t), 'izzycar'));
    }

    // ── 3. Imagens de partilha absolutas ───────────────────────────────────

    public function test_og_and_twitter_images_are_absolute_on_every_fixture_page(): void
    {
        $host = parse_url(url('/'), PHP_URL_HOST);
        foreach ($this->fixture() as $name => $url) {
            $xp = $this->dom($url);
            foreach ([['property', 'og:image'], ['property', 'og:image:secure_url'], ['name', 'twitter:image']] as [$attr, $key]) {
                $v = $this->meta($xp, $attr, $key);
                if ($v === null) {
                    continue;
                }
                $this->assertMatchesRegularExpression('#^https?://#', $v, "$name $key relativo: $v");
                // Host da aplicação ou o do site em produção (imagens do registo de SEO no CMS guardam o URL completo).
                $this->assertContains(parse_url($v, PHP_URL_HOST), [$host, 'izzycar.pt'], "$name $key: $v");
            }
            $this->assertNotNull($this->meta($xp, 'property', 'og:image'), "$name og:image");
        }
    }

    // ── 4. Canonical da listagem ───────────────────────────────────────────

    public function test_filtered_vehicle_list_canonical_points_to_the_unfiltered_list(): void
    {
        $this->fixture();
        $list = rtrim(route('vehicles.list'), '/');

        $plain = $this->dom(route('vehicles.list'));
        $this->assertSame($list, rtrim($plain->query('//link[@rel="canonical"]/@href')->item(0)->nodeValue, '/'));

        foreach (['?brand=BMW', '?brand=BMW&model=S%C3%A9rie%203&year=2020&fuel=diesel', '?brand=Inexistente'] as $q) {
            $xp = $this->dom(route('vehicles.list').$q);
            $this->assertSame($list, rtrim($xp->query('//link[@rel="canonical"]/@href')->item(0)->nodeValue, '/'), $q);
            $this->assertSame($list, rtrim($this->meta($xp, 'property', 'og:url'), '/'), "og:url $q");
            $robots = $this->meta($xp, 'name', 'robots');
            $this->assertStringNotContainsString('noindex', (string) $robots, 'sem noindex: o canonical chega');
        }
    }

    public function test_audit_reports_canonical_ok_on_filtered_list_urls(): void
    {
        $this->fixture();
        \Illuminate\Support\Facades\Artisan::call('seo:audit', ['--json' => true, '--url' => ['/viaturas', '/viaturas?brand=BMW&fuel=diesel']]);
        $out = json_decode(\Illuminate\Support\Facades\Artisan::output(), true);
        foreach ($out['pages'] as $p) {
            $this->assertNotContains('CANONICAL_DIFERENTE', $p['flags'], $p['url']);
            $this->assertNotContains('CANONICAL_AUSENTE', $p['flags'], $p['url']);
            $this->assertNotContains('IMG_SEM_ALT', $p['flags'], $p['url']);
        }
    }

    // ── 5. Alt nas imagens ─────────────────────────────────────────────────

    public function test_no_image_without_alt_attribute_on_fixture_pages(): void
    {
        foreach ($this->fixture() as $name => $url) {
            $xp = $this->dom($url);
            foreach ($xp->query('//img[not(ancestor::noscript)]') as $img) {
                $this->assertTrue($img->hasAttribute('alt'), "$name: <img> sem alt: ".$img->getAttribute('src'));
            }
        }
    }

    public function test_vehicle_cover_and_news_images_have_descriptive_alt(): void
    {
        $this->fixture();
        $xp = $this->dom(route('vehicles.details', ['brand' => 'bmw', 'model' => 'serie-3', 'id' => 'V3-2026-042']));
        $alts = [];
        foreach ($xp->query('//*[@data-vd-photo]/@alt') as $a) {
            $alts[] = $a->nodeValue;
        }
        $this->assertCount(2, $alts);
        $this->assertSame(2, count(array_unique($alts)), 'alt distinto por fotografia');
        foreach ($alts as $alt) {
            $this->assertStringContainsString('BMW Série 3', $alt);
        }

        $news = $this->dom(route('frontend.news-details', 'isv-custos'));
        $cover = $news->query('//article//img | //main//img')->item(0);
        $this->assertNotNull($cover);
        $this->assertStringContainsString('ISV', $cover->getAttribute('alt'));
    }
}
