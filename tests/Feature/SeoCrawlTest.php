<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use App\Support\Sitemap\SitemapBuilder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Rastreio: robots.txt, sitemap (SitemapBuilder) e comando sitemap:generate. */
class SeoCrawlTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function vehicle(array $over = []): V3Vehicle
    {
        V3Vehicle::unguard();
        $v = V3Vehicle::create($over + ['reference' => 'IZ-1', 'brand' => 'Audi', 'model' => 'A3', 'show_online' => true]);
        V3Vehicle::reguard();

        return $v;
    }

    private function sitemap(): string
    {
        return $this->get('/sitemap.xml')->assertOk()->getContent();
    }

    /** Regra mais longa vence (como o Google); em empate, Allow. Suporta * e $. */
    private function robotsAllows(string $path): bool
    {
        $best = ['len' => -1, 'allow' => true];
        foreach (array_map('trim', file(base_path('public/robots.txt'))) as $line) {
            if (! preg_match('/^(Allow|Disallow):\s*(\S+)/', $line, $m)) {
                continue;
            }
            $rx = '#^'.str_replace(['\*', '\$'], ['.*', '$'], preg_quote($m[2], '#')).'#';
            $allow = $m[1] === 'Allow';
            $len = strlen($m[2]);
            if (preg_match($rx, $path) && ($len > $best['len'] || ($len === $best['len'] && $allow))) {
                $best = ['len' => $len, 'allow' => $allow];
            }
        }

        return $best['allow'];
    }

    public function test_sitemap_image_urls_are_allowed_by_robots(): void
    {
        $v = $this->vehicle();
        V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => "v3-vehicles/{$v->id}/photos/capa.webp", 'order_position' => 1, 'is_cover' => true]);

        $urls = collect((new SitemapBuilder)->urls())->pluck('images')->flatten();

        $this->assertNotEmpty($urls);
        foreach ($urls as $img) {
            $this->assertTrue($this->robotsAllows(parse_url($img, PHP_URL_PATH)), "robots bloqueia $img");
        }
    }

    public function test_robots_txt_allows_storage_blocks_private_routes_and_has_absolute_sitemap(): void
    {
        $lines = array_map('trim', file(base_path('public/robots.txt')));

        $this->assertContains('Disallow: /storage/', $lines);
        $this->assertNotContains('Allow: /storage/', $lines);
        foreach ([
            '/storage/v3-vehicles/*/photos/', '/storage/news/covers/', '/storage/news/gallery/',
            '/storage/settings/', '/storage/photos/*/seo/',
        ] as $path) {
            $this->assertContains('Allow: '.$path, $lines);
        }
        foreach (['inspections', 'import-opportunities', 'proposals', 'retoma', 'consignment-evaluations', 'newsletter-offers'] as $sensitive) {
            $this->assertFalse($this->robotsAllows("/storage/$sensitive/1/x.jpg"), "/storage/$sensitive/ não pode estar aberto");
        }
        foreach ([
            '/gestao/', '/api/', '/proposta/', '/legalizacao/estado/', '/simulador-custos/resultado/',
            '/newsletter/', '/definir-password', '/registo-angariador', '/viaturas-filtradas',
        ] as $path) {
            $this->assertContains('Disallow: '.$path, $lines);
        }
        // A paginação não se bloqueia: o Google tem de chegar aos conteúdos das páginas seguintes.
        $this->assertNotContains('Disallow: /*?*page=', $lines);
        $this->assertContains('Sitemap: https://izzycar.pt/sitemap.xml', $lines);
    }

    public function test_robots_private_paths_match_real_routes(): void
    {
        $uris = collect(app('router')->getRoutes()->getRoutes())->map(fn ($r) => '/'.ltrim($r->uri(), '/'));
        foreach (['/gestao', '/proposta/', '/legalizacao/estado/', '/simulador-custos/resultado/', '/newsletter/', '/definir-password', '/registo-angariador', '/viaturas-filtradas'] as $prefix) {
            $this->assertTrue($uris->contains(fn ($u) => str_starts_with($u, $prefix)), "Sem rota para $prefix");
        }
    }

    public function test_sitemap_is_well_formed_xml_with_xml_content_type(): void
    {
        $res = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString('xml', $res->headers->get('Content-Type'));
        $this->assertNotFalse(simplexml_load_string($res->getContent()));
    }

    public function test_sitemap_locs_are_absolute_unique_and_exclude_retomas_venda_and_changefreq(): void
    {
        config(['app.url' => 'https://izzycar.pt']);
        URL::forceRootUrl('https://izzycar.pt');
        URL::forceScheme('https');
        $v = $this->vehicle();
        V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => "v3-vehicles/{$v->id}/photos/a.jpg", 'order_position' => 1, 'is_cover' => true]);
        $body = $this->sitemap();

        preg_match_all('#<(?:image:)?loc>([^<]*)</(?:image:)?loc>#', $body, $m);
        $locs = array_map('htmlspecialchars_decode', $m[1]);
        $this->assertNotEmpty($locs);
        foreach ($locs as $loc) {
            $this->assertMatchesRegularExpression('#^https://izzycar\.pt(/|$)#', $loc);
            $this->assertStringNotContainsString('localhost', $loc);
        }
        $locs = array_map('htmlspecialchars_decode', (function () use ($body) {
            preg_match_all('#<loc>([^<]*)</loc>#', $body, $x);

            return $x[1];
        })());
        $this->assertSame($locs, array_values(array_unique($locs)), 'URLs duplicados');
        $this->assertStringNotContainsString('/retomas', $body);
        $this->assertStringNotContainsString('/venda', $body);
        $this->assertStringNotContainsString('changefreq', $body);
        $this->assertStringNotContainsString('priority', $body);
    }

    public function test_sitemap_excludes_vehicles_without_reference_and_offline_ones(): void
    {
        $this->vehicle(['reference' => null, 'model' => 'Leon', 'brand' => 'Seat']);
        $this->vehicle(['reference' => '', 'model' => 'Ibiza', 'brand' => 'Seat']);
        $this->vehicle(['reference' => 'IZ-OFF', 'brand' => 'Fiat', 'model' => 'Panda', 'show_online' => false]);
        $this->vehicle(['reference' => 'IZ-OK']);

        $body = $this->sitemap();

        $this->assertStringContainsString('/viaturas/audi/a3/IZ-OK</loc>', $body);
        $this->assertStringNotContainsString('seat', $body);
        $this->assertStringNotContainsString('IZ-OFF', $body);
    }

    public function test_sitemap_escapes_ampersands_and_lastmod_is_iso8601(): void
    {
        $this->vehicle(['reference' => 'IZ&1', 'brand' => 'Mercedes & Benz']);
        NewsArticle::unguard();
        NewsArticle::create(['title' => 'Pais', 'slug' => 'pais&filhos', 'content' => 'x', 'status' => 'Publicado', 'published_at' => now()]);
        NewsArticle::reguard();

        $body = $this->sitemap();

        $this->assertNotFalse(simplexml_load_string($body));
        $this->assertStringNotContainsString('pais&filhos', $body);
        $this->assertStringContainsString('pais&amp;filhos', $body);
        preg_match_all('#<lastmod>([^<]*)</lastmod>#', $body, $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $d) {
            $this->assertNotFalse(\DateTimeImmutable::createFromFormat(\DATE_ATOM, $d), "lastmod inválido: $d");
        }
    }

    public function test_sitemap_has_absolute_image_entries_for_vehicle_photos(): void
    {
        $v = $this->vehicle();
        V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'vehicles/a b.jpg', 'order_position' => 2, 'is_cover' => false]);
        V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'vehicles/capa.jpg', 'order_position' => 1, 'is_cover' => true]);

        $body = $this->sitemap();

        $xml = simplexml_load_string($body);
        $xml->registerXPathNamespace('i', 'http://www.google.com/schemas/sitemap-image/1.1');
        $imgs = array_map('strval', $xml->xpath('//i:image/i:loc'));
        $this->assertSame([url('storage/vehicles/capa.jpg'), url('storage/vehicles/a%20b.jpg')], $imgs);
        foreach ($imgs as $img) {
            $this->assertStringStartsWith(url('/'), $img);
        }
    }

    public function test_builder_urls_have_loc_lastmod_and_images_and_published_news_only(): void
    {
        $this->vehicle();
        NewsArticle::unguard();
        NewsArticle::create(['title' => 'A', 'slug' => 'a', 'content' => 'x', 'status' => 'Publicado', 'published_at' => now()]);
        NewsArticle::create(['title' => 'B', 'slug' => 'b', 'content' => 'x', 'status' => 'Rascunho', 'published_at' => now()]);
        NewsArticle::reguard();

        $urls = collect((new SitemapBuilder)->urls());

        $this->assertTrue($urls->every(fn ($u) => isset($u['loc'], $u['images']) && array_key_exists('lastmod', $u)));
        $locs = $urls->pluck('loc');
        $this->assertTrue($locs->contains(url('/noticias/a')));
        $this->assertFalse($locs->contains(url('/noticias/b')));
        $this->assertNotNull($urls->firstWhere('loc', url('/noticias/a'))['lastmod']);
    }

    public function test_generate_command_does_not_write_to_public_nor_populate_http_cache(): void
    {
        Storage::fake('local');
        $this->assertFileDoesNotExist(public_path('sitemap.xml'), 'o sitemap estático servido tem de ter sido removido');
        Cache::put(SitemapBuilder::cacheKey(), 'antigo', 3600);

        $this->artisan('sitemap:generate')->assertExitCode(0);

        $this->assertFileDoesNotExist(public_path('sitemap.xml'));
        $this->assertFalse(Cache::has(SitemapBuilder::cacheKey()), 'o comando não pode deixar a cache servida preenchida');
        Storage::disk('local')->assertExists('sitemap.xml');
        $copy = Storage::disk('local')->get('sitemap.xml');
        $this->assertNotFalse(simplexml_load_string($copy));
        $this->assertSame((new SitemapBuilder)->xml(), $copy);
    }

    public function test_generate_command_warns_when_app_url_is_localhost_or_not_https(): void
    {
        Storage::fake('local');
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');

        $this->artisan('sitemap:generate')->expectsOutputToContain('ATENÇÃO: APP_URL')->expectsOutput('Sitemap gerado com sucesso!')->assertExitCode(0);
    }

    public function test_generate_command_does_not_warn_with_https_app_url(): void
    {
        Storage::fake('local');
        config(['app.url' => 'https://izzycar.pt']);
        URL::forceRootUrl('https://izzycar.pt');

        $this->artisan('sitemap:generate')->doesntExpectOutputToContain('ATENÇÃO')->assertExitCode(0);
    }
}
