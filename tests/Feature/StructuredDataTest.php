<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\Setting;
use App\Models\V3Vehicle;
use App\Support\StructuredData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\StructuredDataFixture;
use Tests\TestCase;

/** Dados estruturados centralizados (App\Support\StructuredData + <x-iz.jsonld>). */
class StructuredDataTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;
    use StructuredDataFixture;

    /** Chaves cujo valor é um URL (ou lista de URLs) e tem de ser absoluto. */
    private const URL_KEYS = ['url', 'item', 'image', 'sameAs', '@id', 'logo'];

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

    // ── Utilitários ────────────────────────────────────────────────────────

    private function html(string $url): string
    {
        return $this->get($url)->assertOk()->getContent();
    }

    /** @return array<int, array<string, mixed>> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }

    private function block(array $blocks, string $type): ?array
    {
        return collect($blocks)->first(fn ($b) => ($b['@type'] ?? null) === $type);
    }

    /** Percorre o JSON e devolve [caminho => valor] de todas as folhas. */
    private function leaves(array $data, string $path = ''): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $p = $path === '' ? (string) $k : "$path.$k";
            if (is_array($v)) {
                $out += $this->leaves($v, $p);
                if ($v === []) {
                    $out[$p] = $v;
                }
            } else {
                $out[$p] = $v;
            }
        }

        return $out;
    }

    private function assertWellFormed(array $block, string $label): void
    {
        foreach ($this->leaves($block) as $path => $value) {
            $this->assertNotNull($value, "$label: null em $path");
            $this->assertNotSame('', is_string($value) ? trim($value) : $value, "$label: texto vazio em $path");
            $this->assertNotSame([], $value, "$label: lista vazia em $path");
            $this->assertDoesNotMatchRegularExpression('/(^|\.)(aggregateRating|review|reviews)(\.|$)/i', $path, "$label: $path");

            $keys = explode('.', $path);
            $urlKey = collect($keys)->reverse()->first(fn ($k) => ! is_numeric($k));
            $isUrl = in_array($urlKey, self::URL_KEYS, true) || ($urlKey === 'url' && in_array('logo', $keys, true));
            if ($isUrl && is_string($value)) {
                $this->assertMatchesRegularExpression('#^https?://[^/\s]+#', $value, "$label: URL não absoluto em $path");
            }
        }
    }

    // ── json() e componente ────────────────────────────────────────────────

    public function test_json_escapes_tags_and_ampersands_and_round_trips(): void
    {
        $evil = 'ISV & custos </script><b>x</b> \'"';
        $json = StructuredData::json(['@type' => 'Thing', 'name' => $evil, 'empty' => '', 'none' => null, 'list' => []]);

        $this->assertStringNotContainsString('<', $json);
        $this->assertStringNotContainsString('>', $json);
        $this->assertStringNotContainsString('&', $json);
        $this->assertSame(['@type' => 'Thing', 'name' => $evil], json_decode($json, true, 512, JSON_THROW_ON_ERROR));
        $this->assertStringContainsString('ISV '.substr(json_encode('& custos </script>', JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES), 1, -1), $json);
    }

    public function test_clean_drops_nulls_and_empties_recursively_and_reindexes_lists(): void
    {
        $this->assertSame(
            ['a' => ['x' => 0, 'y' => '0'], 'b' => ['k', 'z'], 'c' => false],
            StructuredData::clean(['a' => ['x' => 0, 'y' => '0', 'n' => null], 'b' => ['k', '', null, 'z', []], 'c' => false, 'd' => '  ', 'e' => ['f' => null]])
        );
    }

    public function test_component_prints_one_script_per_block_and_nothing_for_null(): void
    {
        $this->assertSame('', trim(Blade::render('<x-iz.jsonld :data="$d" />', ['d' => null])));

        $out = Blade::render('<x-iz.jsonld :data="$d" />', ['d' => [
            StructuredData::node('Thing', ['name' => '</script><script>alert(1)</script>']),
            null,
            StructuredData::node('Thing', ['name' => 'B & C']),
        ]]);

        $this->assertSame(2, substr_count($out, '<script type="application/ld+json">'));
        $this->assertSame(2, substr_count($out, '</script>'));
        $this->assertStringNotContainsString('alert(1)</script>', $out);
        $blocks = $this->jsonLd($out);
        $this->assertSame('</script><script>alert(1)</script>', $blocks[0]['name']);
        $this->assertSame('B & C', $blocks[1]['name']);
    }

    // ── Empresa e site ─────────────────────────────────────────────────────

    public function test_organization_keeps_every_key_of_the_old_partial_and_only_adds_a_contact_point(): void
    {
        $old = json_decode(file_get_contents(base_path('tests/Fixtures/structured-data/home.json')), true)[0];
        $new = StructuredData::organization();

        $this->assertSame('AutoDealer', $old['@type']);
        $this->assertSame(array_merge(array_keys($old), ['contactPoint']), array_keys($new));
        $this->assertSame($old, array_diff_key($new, ['contactPoint' => true]));
        $this->assertSame([[
            '@type' => 'ContactPoint', 'contactType' => 'customer service', 'telephone' => '+351 912 345 678',
            'email' => 'geral@exemplo.pt', 'areaServed' => 'PT', 'availableLanguage' => 'pt-PT',
        ]], $new['contactPoint']);
        $this->assertArrayNotHasKey('openingHours', $new);
        $this->assertArrayNotHasKey('aggregateRating', $new);
    }

    public function test_organization_without_contacts_has_no_empty_fields(): void
    {
        Setting::whereIn('label', ['phone', 'email', 'address'])->update(['value' => '']);
        Setting::where('label', 'facebook')->update(['value' => 'não é url']);
        Cache::flush();

        $org = StructuredData::organization();

        $this->assertArrayNotHasKey('telephone', $org);
        $this->assertArrayNotHasKey('email', $org);
        $this->assertArrayNotHasKey('contactPoint', $org);
        $this->assertSame(['@type' => 'PostalAddress', 'addressCountry' => 'PT'], $org['address']);
        $this->assertSame(['https://www.instagram.com/exemplo/'], $org['sameAs']);
        $this->assertWellFormed($org, 'organization');
    }

    public function test_layout_block_decodes_settings_with_special_characters_literally(): void
    {
        Setting::where('label', 'address')->update(['value' => 'Rua A & B, "2.º" </script><b>x</b>']);
        Cache::flush();

        $html = $this->html(route('frontend.privacy'));
        $org = $this->block($this->jsonLd($html), 'AutoDealer');

        $this->assertSame('Rua A & B, "2.º" </script><b>x</b>', $org['address']['streetAddress']);
        $this->assertStringNotContainsString('</script><b>x', $html);
        $this->assertSame(1, substr_count($html, '"@type": "AutoDealer"'));
    }

    public function test_website_block_is_on_the_home_page_without_search_action(): void
    {
        $this->fixture();
        $site = $this->block($this->jsonLd($this->html(route('frontend.home'))), 'WebSite');

        $this->assertSame([
            '@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => StructuredData::WEBSITE_ID,
            'name' => 'Izzycar', 'url' => 'https://izzycar.pt', 'inLanguage' => 'pt-PT',
            'publisher' => ['@id' => StructuredData::ORGANIZATION_ID],
        ], $site);
    }

    // ── Trilho, FAQ e listas ───────────────────────────────────────────────

    public function test_breadcrumb_has_contiguous_positions_and_absolute_items(): void
    {
        $bc = StructuredData::breadcrumb([
            ['label' => 'Início', 'url' => route('frontend.home')],
            ['name' => 'Notícias', 'url' => '/noticias'],
            ['label' => 'Artigo'],
        ], route('frontend.news-details', 'x'));

        $this->assertSame('BreadcrumbList', $bc['@type']);
        $this->assertSame([1, 2, 3], array_column($bc['itemListElement'], 'position'));
        $this->assertSame(['Início', 'Notícias', 'Artigo'], array_column($bc['itemListElement'], 'name'));
        $this->assertSame(url('/noticias'), $bc['itemListElement'][1]['item']);
        $this->assertSame(route('frontend.news-details', 'x'), $bc['itemListElement'][2]['item']);
        $this->assertWellFormed($bc, 'breadcrumb');

        $nested = StructuredData::breadcrumb([['label' => 'Início', 'url' => '/'], ['label' => 'Atual']], null, true);
        $this->assertArrayNotHasKey('@context', $nested);
        $this->assertArrayNotHasKey('item', $nested['itemListElement'][1]);
    }

    public function test_pages_with_a_visible_breadcrumb_have_a_matching_breadcrumb_list(): void
    {
        $this->fixture();
        foreach ([
            'frontend.privacy' => [__('site.breadcrumb_home'), __('legal.privacy.title')],
            'frontend.terms' => [__('site.breadcrumb_home'), __('legal.terms.title')],
            'consignment.evaluation' => [__('site.breadcrumb_home'), __('consignment.page.breadcrumb'), __('consignment.form.breadcrumb')],
        ] as $route => $names) {
            $url = route($route);
            $html = $this->html($url);
            $nav = Str::between($html, '<nav class="iz-breadcrumb', '</nav>');
            foreach ($names as $name) {
                $this->assertStringContainsString(e($name), $nav, "$route: trilho visível");
            }

            $bc = $this->block($this->jsonLd($html), 'BreadcrumbList');
            $this->assertNotNull($bc, $route);
            $this->assertSame($names, array_column($bc['itemListElement'], 'name'), $route);
            $this->assertSame(route('frontend.home'), $bc['itemListElement'][0]['item'], $route);
            $this->assertSame($url, end($bc['itemListElement'])['item'], $route);
        }
    }

    public function test_faq_needs_visible_questions_and_strips_html(): void
    {
        $this->assertNull(StructuredData::faq([]));
        $this->assertNull(StructuredData::faq([['q' => '', 'a' => 'x']]));

        $faq = StructuredData::faq([['q' => '<b>Quanto custa?</b>', 'a' => '<p>Depende &amp; varia.</p>'], ['q' => 'Demora?', 'text' => 'Sim.']]);

        $this->assertSame('FAQPage', $faq['@type']);
        $this->assertCount(2, $faq['mainEntity']);
        $this->assertSame(['@type' => 'Question', 'name' => 'Quanto custa?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Depende & varia.']], $faq['mainEntity'][0]);
    }

    public function test_faq_page_only_where_the_faq_is_visible(): void
    {
        $pages = $this->fixture();
        foreach ($pages as $name => $url) {
            $html = $this->html($url);
            $hasFaq = $this->block($this->jsonLd($html), 'FAQPage') !== null;
            $this->assertSame(in_array($name, ['import', 'legalization', 'consignment'], true), $hasFaq, $name);
            if ($hasFaq) {
                $this->assertStringContainsString('<details', $html, "$name: FAQ visível");
                foreach ($this->block($this->jsonLd($html), 'FAQPage')['mainEntity'] as $q) {
                    $this->assertStringContainsString(e($q['name']), $html, "$name: pergunta visível");
                }
            }
        }
    }

    public function test_item_list_positions_and_null_without_items(): void
    {
        $this->assertNull(StructuredData::itemList([]));
        $list = StructuredData::itemList([['url' => url('/a'), 'name' => 'A'], ['url' => url('/b'), 'name' => 'B']], ['name' => 'Lista']);

        $this->assertSame(['@context', '@type', 'name', 'itemListElement'], array_keys($list));
        $this->assertSame(['@type' => 'ListItem', 'position' => 2, 'url' => url('/b'), 'name' => 'B'], $list['itemListElement'][1]);
    }

    // ── Viaturas ───────────────────────────────────────────────────────────

    public function test_vehicle_in_stock_has_car_with_offer(): void
    {
        $this->fixture();
        $v = V3Vehicle::where('reference', 'V3-2026-042')->first();
        $car = StructuredData::vehicle($v, 'https://izzycar.pt/viaturas/bmw/serie-3/V3-2026-042', 'Automática');

        foreach (['name', 'brand', 'model', 'image', 'url', 'offers'] as $key) {
            $this->assertArrayHasKey($key, $car);
        }
        $this->assertSame('Car', $car['@type']);
        $this->assertSame('BMW', $car['brand']['name']);
        $this->assertSame('Automática', $car['vehicleTransmission']);
        $this->assertSame(['@type' => 'QuantitativeValue', 'value' => 85000, 'unitCode' => 'KMT'], $car['mileageFromOdometer']);
        $this->assertSame('27900', $car['offers']['price']);
        $this->assertSame('EUR', $car['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $car['offers']['availability']);
        $this->assertSame(StructuredData::ORGANIZATION_ID, $car['offers']['seller']['@id']);
        $this->assertSame(url('/storage/vehicles/b.jpg'), $car['image']);
        $this->assertWellFormed($car, 'car');
    }

    public function test_sold_and_reserved_vehicles_have_no_car_nor_offer(): void
    {
        $pages = $this->fixture();
        $sold = V3Vehicle::where('reference', 'V3-2026-044')->first();
        $this->assertNull(StructuredData::vehicle($sold, 'https://izzycar.pt/x'));
        $sold->update(['status' => 'reservado']);
        $this->assertNull(StructuredData::vehicle($sold->fresh(), 'https://izzycar.pt/x'));

        $blocks = $this->jsonLd($this->html($pages['vehicle-sold']));
        $this->assertNull($this->block($blocks, 'Car'));
        foreach ($blocks as $block) {
            $this->assertArrayNotHasKey('offers', $block);
            $this->assertEmpty(array_filter(array_keys($this->leaves($block)), fn ($p) => str_contains($p, 'offers') || str_ends_with($p, 'price')));
        }
    }

    public function test_offer_price_is_the_price_the_page_shows(): void
    {
        $pages = $this->fixture();
        foreach (['vehicle-stock' => 27900.4, 'vehicle-discount' => 18500.0] as $page => $shown) {
            $html = $this->html($pages[$page]);
            $car = $this->block($this->jsonLd($html), 'Car');

            $this->assertSame((string) round($shown), $car['offers']['price'], $page);
            $value = Str::before(Str::after($html, 'iz-vd-price__value">'), '</span>');
            $this->assertSame(iz_money($shown), html_entity_decode($value), $page);
        }
        // Com desconto, o preço riscado (20 000 €) não é o da oferta.
        $this->assertStringContainsString('<del>'.e(iz_money(20000)).'</del>', $this->html($pages['vehicle-discount']));
    }

    // ── Notícias ───────────────────────────────────────────────────────────

    public function test_article_has_the_required_fields_with_real_dates_and_absolute_image(): void
    {
        $this->fixture();
        $a = NewsArticle::where('slug', 'isv-custos')->first();
        $url = route('frontend.news-details', $a->slug);
        $art = StructuredData::article($a, $url);

        foreach (['headline', 'image', 'datePublished', 'dateModified', 'author', 'publisher', 'mainEntityOfPage'] as $key) {
            $this->assertArrayHasKey($key, $art);
        }
        $this->assertSame(url('/storage/news/capa.jpg'), $art['image']['url']);
        $this->assertSame($a->published_at->toIso8601String(), $art['datePublished']);
        $this->assertSame('Organization', $art['publisher']['@type']);
        $this->assertSame(StructuredData::LOGO_URL, $art['publisher']['logo']['url']);
        $this->assertWellFormed($art, 'article');

        // Sem data de publicação: a data de criação do registo (não o momento do pedido); sem capa: o logótipo, sem medidas inventadas.
        $bare = NewsArticle::where('slug', 'sem-capa')->first();
        $bare->forceFill(['created_at' => Carbon::parse('2026-01-05 08:00:00')])->saveQuietly();
        $art = StructuredData::article($bare->fresh(), $url);
        $this->assertSame(Carbon::parse('2026-01-05 08:00:00')->toIso8601String(), $art['datePublished']);
        $this->assertSame(['@type' => 'ImageObject', 'url' => url('/img/logo-simples.png')], $art['image']);
    }

    public function test_article_headline_is_at_most_110_characters(): void
    {
        $a = new NewsArticle(['title' => str_repeat('Importação ', 20), 'slug' => 'longo']);
        $headline = StructuredData::article($a, 'https://izzycar.pt/noticias/longo')['headline'];

        $this->assertLessThanOrEqual(110, mb_strlen($headline));
        $this->assertStringEndsWith('…', $headline);
    }

    // ── Todas as páginas ───────────────────────────────────────────────────

    public function test_every_block_on_every_public_page_is_well_formed(): void
    {
        $pages = $this->fixture();
        foreach ($pages as $name => $url) {
            $html = $this->html($url);
            $this->assertStringNotContainsString('aggregateRating', $html, $name);
            $blocks = $this->jsonLd($html);
            $this->assertNotEmpty($blocks, $name);
            $types = array_column($blocks, '@type');
            $this->assertContains('AutoDealer', $types, $name);
            $this->assertContains('WebSite', $types, $name);

            foreach ($blocks as $i => $block) {
                $this->assertSame('https://schema.org', $block['@context'] ?? null, "$name#$i");
                $this->assertWellFormed($block, "$name#$i");
            }

            // Referências por @id resolvem para um bloco da mesma página.
            $ids = collect($blocks)->pluck('@id')->filter()->all();
            foreach ($blocks as $block) {
                foreach ($this->leaves($block) as $path => $value) {
                    if (str_ends_with($path, '@id') && str_contains((string) $value, '#') && substr_count($path, '.') > 0 && ! str_contains($path, 'mainEntityOfPage')) {
                        $this->assertContains($value, $ids, "$name: referência $path sem bloco");
                    }
                }
            }

            // Trilhos: posições 1..n e item absoluto.
            foreach (array_filter($blocks, fn ($b) => ($b['@type'] ?? null) === 'BreadcrumbList') as $bc) {
                $this->assertSame(range(1, count($bc['itemListElement'])), array_column($bc['itemListElement'], 'position'), $name);
            }
        }
    }

    /** Nomes do trilho visível (<nav class="iz-breadcrumb">), pela ordem; null se a página não tiver trilho. */
    private function visibleTrail(string $html): ?array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        $nav = (new \DOMXPath($dom))->query('//nav[contains(concat(" ", normalize-space(@class), " "), " iz-breadcrumb ")]')->item(0);
        if (! $nav) {
            return null;
        }
        $names = [];
        foreach ((new \DOMXPath($dom))->query('.//li', $nav) as $li) {
            $names[] = trim(preg_replace('/\s+/u', ' ', $li->textContent));
        }

        return $names;
    }

    /** BreadcrumbList da página: bloco próprio ou aninhado em "breadcrumb" (ContactPage). */
    private function breadcrumbList(array $blocks): ?array
    {
        foreach ($blocks as $b) {
            if (($b['@type'] ?? null) === 'BreadcrumbList') {
                return $b;
            }
            if (($b['breadcrumb']['@type'] ?? null) === 'BreadcrumbList') {
                return $b['breadcrumb'];
            }
        }

        return null;
    }

    public function test_breadcrumb_json_ld_names_equal_the_visible_trail_on_every_page(): void
    {
        $pages = $this->fixture();
        // Título longo: o trilho visível encurta-o a 50 caracteres e o JSON-LD tem de dizer o mesmo.
        NewsArticle::create(['title' => str_repeat('Importar carro da Alemanha ', 4), 'slug' => 'titulo-longo', 'content' => '<p>x</p>', 'status' => 'Publicado', 'published_at' => now()]);
        $pages['news-article-long'] = route('frontend.news-details', 'titulo-longo');
        $pages['legal-terms'] = route('frontend.terms');

        $checked = 0;
        foreach ($pages as $name => $url) {
            $html = $this->html($url);
            $visible = $this->visibleTrail($html);
            if ($visible === null) {
                continue;
            }
            $bc = $this->breadcrumbList($this->jsonLd($html));
            $this->assertNotNull($bc, "$name: trilho visível sem BreadcrumbList");
            $this->assertSame($visible, array_column($bc['itemListElement'], 'name'), $name);
            // Último item = a própria página (as notícias usam o domínio https://izzycar.pt fixo: compara-se o caminho).
            $this->assertSame(parse_url($url, PHP_URL_PATH) ?: '/', parse_url(end($bc['itemListElement'])['item'], PHP_URL_PATH) ?: '/', "$name: último item");
            $checked++;
        }
        $this->assertGreaterThanOrEqual(17, $checked);
    }

    public function test_consignment_breadcrumb_is_its_own_block_not_a_service_property(): void
    {
        $pages = $this->fixture();
        $blocks = $this->jsonLd($this->html($pages['consignment']));

        $this->assertArrayNotHasKey('breadcrumb', $this->block($blocks, 'Service'));
        $this->assertNotNull($this->block($blocks, 'BreadcrumbList'));
    }

    /** @return array<string, array{0: float, 1: string, 2: string}> */
    public static function halfPrices(): array
    {
        return [
            '27900,50' => [27900.50, '27901', '27.901'],
            '27901,50' => [27901.50, '27902', '27.902'],
            '18999,50' => [18999.50, '19000', '19.000'],
            '27900,40' => [27900.40, '27900', '27.900'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('halfPrices')]
    public function test_price_at_the_half_euro_is_rounded_the_same_on_the_page_offer_and_description(float $price, string $offer, string $desc): void
    {
        V3Vehicle::create(['reference' => 'V3-2026-050', 'brand' => 'Audi', 'model' => 'A3', 'asking_price' => $price, 'status' => 'em_stock', 'show_online' => true]);
        $html = $this->html(route('vehicles.details', ['brand' => 'audi', 'model' => 'a3', 'id' => 'V3-2026-050']));

        $shown = html_entity_decode(Str::before(Str::after($html, 'iz-vd-price__value">'), '</span>'));
        $this->assertSame(number_format((float) $offer, 0, ',', "\u{a0}")."\u{a0}€", str_replace(["\u{202f}", ' '], "\u{a0}", $shown));
        $this->assertSame($offer, $this->block($this->jsonLd($html), 'Car')['offers']['price']);
        $this->assertMatchesRegularExpression('#<meta name="description" content="[^"]*'.preg_quote($desc, '#').' €#', $html);
    }

    public function test_no_sitemap_page_has_ratings_or_reviews_in_its_json_ld(): void
    {
        $this->fixture();
        $urls = (new \App\Support\Sitemap\SitemapBuilder())->urls();
        $this->assertTrue(collect($urls)->contains(fn ($u) => str_contains($u['path'], '/viaturas/')), 'sitemap sem viaturas');
        $this->assertTrue(collect($urls)->contains(fn ($u) => str_contains($u['path'], '/noticias/')), 'sitemap sem notícias');

        foreach ($urls as $u) {
            foreach ($this->jsonLd($this->html($u['path'])) as $block) {
                foreach (array_keys($this->leaves($block)) as $path) {
                    $this->assertDoesNotMatchRegularExpression('/(^|\.)(aggregateRating|reviews?)(\.|$)/i', $path, $u['path']);
                }
                $this->assertStringNotContainsStringIgnoringCase('"Review"', json_encode($block), $u['path']);
                $this->assertStringNotContainsStringIgnoringCase('AggregateRating', json_encode($block), $u['path']);
            }
        }
    }

    public function test_seo_audit_finds_no_invalid_json_ld(): void
    {
        $this->fixture();

        Artisan::call('seo:audit', ['--json' => true]);
        $out = json_decode(Artisan::output(), true);

        $this->assertIsArray($out);
        $this->assertNotEmpty($out['pages']);
        foreach ($out['pages'] as $p) {
            $this->assertNotContains('JSONLD_INVALIDO', $p['flags'] ?? [], $p['url']);
            $this->assertNotContains('JSONLD_INVALIDO', $p['severe'] ?? [], $p['url']);
            $this->assertNotEmpty($p['jsonld'], $p['url']);
        }
    }
}
