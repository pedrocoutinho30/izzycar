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
        $this->assertStringNotContainsString('localhost', str_replace(url('/'), '', $body));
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
}
