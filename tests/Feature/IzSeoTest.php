<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\V3Vehicle;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Componente <x-iz.seo> e sitemap dinâmico. */
class IzSeoTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_sitemap_is_xml_with_absolute_urls_and_no_hreflang_when_single_language(): void
    {
        $res = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString('xml', $res->headers->get('Content-Type'));
        $body = $res->getContent();
        $this->assertStringContainsString('<loc>'.route('frontend.import').'</loc>', $body);
        $this->assertStringNotContainsString('hreflang', $body);
        preg_match_all('#<loc>([^<]*)</loc>#', $body, $m);
        $this->assertGreaterThan(5, count($m[1]));
        // Páginas à espera de decisão do dono: fora do sitemap (a antiga lista também não as tinha).
        $this->assertStringNotContainsString('/retomas', $body);
        $this->assertStringNotContainsString('/venda', $body);
        foreach ($m[1] as $loc) {
            $this->assertStringStartsWith(url('/'), htmlspecialchars_decode($loc), 'URL do sitemap fora do domínio da app');
        }
    }

    public function test_sitemap_skips_vehicles_without_reference_instead_of_failing(): void
    {
        V3Vehicle::unguard();
        V3Vehicle::create(['reference' => null, 'brand' => 'Seat', 'model' => 'Leon', 'show_online' => true]);
        V3Vehicle::create(['reference' => '', 'brand' => 'Seat', 'model' => 'Ibiza', 'show_online' => true]);
        V3Vehicle::create(['reference' => 'IZ-OK', 'brand' => 'Audi', 'model' => 'A3', 'show_online' => true]);
        V3Vehicle::reguard();

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('/viaturas/audi/a3/IZ-OK', $body);
        $this->assertStringNotContainsString('seat', $body);
    }

    public function test_sitemap_is_valid_xml_with_special_characters_in_urls(): void
    {
        V3Vehicle::unguard();
        V3Vehicle::create(['reference' => 'IZ&1', 'brand' => 'Mercedes & Benz', 'model' => 'A<3', 'show_online' => true]);
        V3Vehicle::reguard();
        NewsArticle::unguard();
        NewsArticle::create(['title' => 'Pais & filhos', 'slug' => 'pais&filhos', 'content' => 'x', 'status' => 'Publicado', 'published_at' => now()]);
        NewsArticle::reguard();

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $xml = simplexml_load_string($body);
        $this->assertNotFalse($xml, 'sitemap não é XML válido');
        $this->assertStringNotContainsString('pais&filhos', $body);
        $this->assertGreaterThan(0, preg_match_all('#<loc>[^<]*(pais|IZ)[^<]*</loc>#i', $body));
    }

    public function test_sitemap_has_hreflang_and_x_default_when_multilingual(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('hreflang="en"', $body);
        $this->assertStringContainsString('hreflang="x-default"', $body);
    }

    public function test_sitemap_lists_online_vehicles_and_published_news_only(): void
    {
        V3Vehicle::unguard();
        V3Vehicle::create(['reference' => 'IZ-ON', 'brand' => 'Audi', 'model' => 'A3', 'show_online' => true]);
        V3Vehicle::create(['reference' => 'IZ-OFF', 'brand' => 'Audi', 'model' => 'A4', 'show_online' => false]);
        V3Vehicle::reguard();
        NewsArticle::unguard();
        NewsArticle::create(['title' => 'Noticia publicada', 'slug' => 'noticia-publicada', 'content' => 'x', 'status' => 'Publicado', 'published_at' => now()]);
        NewsArticle::create(['title' => 'Noticia rascunho', 'slug' => 'noticia-rascunho', 'content' => 'x', 'status' => 'Rascunho']);
        NewsArticle::reguard();

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('/viaturas/audi/a3/IZ-ON', $body);
        $this->assertStringNotContainsString('IZ-OFF', $body);
        $this->assertStringContainsString('/noticias/noticia-publicada', $body);
        $this->assertStringNotContainsString('noticia-rascunho', $body);
    }

    public function test_component_omits_hreflang_with_single_language(): void
    {
        $html = Blade::render('<x-iz.seo title="Importação" description="Desc" canonical="/importacao" />');

        $this->assertStringContainsString('<title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/importacao').'">', $html);
        $this->assertStringContainsString('og:locale" content="pt_PT"', $html);
        $this->assertStringNotContainsString('hreflang', $html);
    }

    public function test_component_emits_hreflang_when_multilingual(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);

        $html = Blade::render('<x-iz.seo title="Importação" canonical="/importacao" />');

        $this->assertStringContainsString('hreflang="pt"', $html);
        $this->assertStringContainsString('hreflang="en" href="'.url('/en/importacao').'"', $html);
        $this->assertStringContainsString('hreflang="x-default"', $html);
    }

    public function test_component_noindex_emits_robots(): void
    {
        $noindex = Blade::render('<x-iz.seo title="X" :noindex="true" />');
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $noindex);

        $index = Blade::render('<x-iz.seo title="X" />');
        $this->assertStringNotContainsString('noindex', $index);
    }

    private function metaContent(string $html, string $attr, string $key): ?string
    {
        return preg_match('#<meta '.$attr.'="'.preg_quote($key, '#').'"\s+content="([^"]*)"#', $html, $m) ? html_entity_decode($m[1]) : null;
    }

    public function test_component_honours_every_seo_record_field(): void
    {
        $seo = (object) [
            'title' => 'T-seo', 'meta_description' => 'D-seo', 'meta_image' => 'https://x.test/meta.png',
            'canonical_url' => 'https://x.test/canon', 'og_title' => 'OGT', 'og_description' => 'OGD',
            'og_image' => 'https://x.test/og.png', 'og_url' => 'https://x.test/og-url', 'og_type' => 'article',
            'twitter_card' => 'summary', 'twitter_title' => 'TWT', 'twitter_description' => 'TWD',
            'twitter_image' => 'https://x.test/tw.png',
        ];
        $html = Blade::render('<x-iz.seo :seo="$seo" title="Prop" description="PropD" />', ['seo' => $seo]);

        $this->assertStringContainsString('<title>Prop | ', $html);
        $this->assertSame('PropD', $this->metaContent($html, 'name', 'description'));
        $this->assertStringContainsString('<link rel="canonical" href="https://x.test/canon">', $html);
        $this->assertSame('OGT', $this->metaContent($html, 'property', 'og:title'));
        $this->assertSame('OGD', $this->metaContent($html, 'property', 'og:description'));
        $this->assertSame('https://x.test/og.png', $this->metaContent($html, 'property', 'og:image'));
        $this->assertSame('https://x.test/og-url', $this->metaContent($html, 'property', 'og:url'));
        $this->assertSame('article', $this->metaContent($html, 'property', 'og:type'));
        $this->assertSame('summary', $this->metaContent($html, 'name', 'twitter:card'));
        $this->assertSame('TWT', $this->metaContent($html, 'name', 'twitter:title'));
        $this->assertSame('TWD', $this->metaContent($html, 'name', 'twitter:description'));
        $this->assertSame('https://x.test/tw.png', $this->metaContent($html, 'name', 'twitter:image'));
    }

    public function test_component_falls_back_and_emits_no_empty_social_tags(): void
    {
        $seo = (object) [
            'title' => 'T-seo', 'meta_description' => '', 'meta_image' => 'https://x.test/meta.png',
            'canonical_url' => 'https://x.test/canon', 'og_title' => '', 'og_description' => '', 'og_image' => '',
            'og_url' => '', 'og_type' => '', 'twitter_card' => '', 'twitter_title' => '', 'twitter_description' => '', 'twitter_image' => '',
        ];
        $html = Blade::render('<x-iz.seo :seo="$seo" description="Desc" />', ['seo' => $seo]);

        $this->assertSame('T-seo', $this->metaContent($html, 'property', 'og:title'));
        $this->assertSame('Desc', $this->metaContent($html, 'property', 'og:description'));
        $this->assertSame('https://x.test/canon', $this->metaContent($html, 'property', 'og:url'));
        $this->assertSame('website', $this->metaContent($html, 'property', 'og:type'));
        $this->assertSame('summary_large_image', $this->metaContent($html, 'name', 'twitter:card'));
        $this->assertSame('https://x.test/meta.png', $this->metaContent($html, 'property', 'og:image'));
        $this->assertSame('https://x.test/meta.png', $this->metaContent($html, 'name', 'twitter:image'));
        $this->assertDoesNotMatchRegularExpression('#<meta (property|name)="(og|twitter):[a-z:_]+"\s+content=""#', $html);

        $bare = Blade::render('<x-iz.seo title="X" description="" />');
        $this->assertDoesNotMatchRegularExpression('#<meta (property|name)="(og|twitter):[a-z:_]+"\s+content=""#', $bare);
        // Sem imagem própria nem do registo SEO, partilha o logótipo do site (nunca um content vazio).
        $this->assertStringContainsString('/img/logo-simples.png', (string) $this->metaContent($bare, 'property', 'og:image'));
        $this->assertStringContainsString('/img/logo-simples.png', (string) $this->metaContent($bare, 'name', 'twitter:image'));
    }
}

