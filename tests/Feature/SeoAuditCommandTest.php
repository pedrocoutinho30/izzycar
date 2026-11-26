<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\Page;
use App\Models\PageType;
use App\Models\Setting;
use App\Models\V3Vehicle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Comando seo:audit: auditoria on-page só de leitura. */
class SeoAuditCommandTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        foreach (['address', 'email', 'facebook', 'insta', 'phone', 'vat_number', 'logo'] as $label) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => 'x']);
        }
        // Páginas de CMS necessárias às páginas públicas (home, legalização, importação, consignação).
        $type = PageType::create(['name' => 'Home']);
        foreach (['homepage' => 'Home', 'legalizacao-automovel' => 'Legalização Automóvel', 'importacoes' => 'Importações', 'consignacao-automovel' => 'Consignação'] as $slug => $t) {
            Page::create(['title' => $t, 'slug' => $slug, 'page_type_id' => $type->id]);
        }
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });
    }

    /** Regista uma rota de teste com HTML mínimo e configurável. */
    private function page(string $path, array $o = []): string
    {
        $o += [
            'title' => 'Titulo de teste com tamanho adequado',
            'desc' => str_repeat('Descricao de teste. ', 5),
            'canonical' => 'https://izzycar.pt'.$path,
            'robots' => null, 'h1' => 1, 'body' => '', 'jsonld' => [], 'og' => true,
        ];
        $head = ($o['title'] !== null ? "<title>{$o['title']}</title>" : '')
            .($o['desc'] !== null ? "<meta name=\"description\" content=\"{$o['desc']}\">" : '')
            .($o['canonical'] ? "<link rel=\"canonical\" href=\"{$o['canonical']}\">" : '')
            .($o['robots'] ? "<meta name=\"robots\" content=\"{$o['robots']}\">" : '')
            .($o['og'] ? '<meta property="og:image" content="https://izzycar.pt/x.jpg">' : '');
        foreach ($o['jsonld'] as $j) {
            $head .= '<script type="application/ld+json">'.$j.'</script>';
        }
        $html = "<!doctype html><html><head>$head</head><body>".str_repeat('<h1>Titulo</h1>', $o['h1']).$o['body'].'</body></html>';
        Route::get($path, fn () => response($html));

        return $path;
    }

    private function audit(array $paths): array
    {
        $args = ['--json' => true, '--url' => $paths];
        $code = Artisan::call('seo:audit', $args);
        $out = json_decode(Artisan::output(), true);
        $this->assertIsArray($out, 'saída não é JSON');

        return [$code, $out, collect($out['pages'])->keyBy(fn ($p) => parse_url($p['url'], PHP_URL_PATH))];
    }

    public function test_clean_fixture_run_exits_zero_and_reports_each_page(): void
    {
        V3Vehicle::unguard();
        V3Vehicle::create(['reference' => 'IZ-1', 'brand' => 'Audi', 'model' => 'A3', 'show_online' => true]);
        V3Vehicle::reguard();
        NewsArticle::create(['title' => 'Noticia de teste', 'slug' => 'noticia-teste', 'content' => '<p>Texto</p>', 'summary' => 'Resumo', 'subtitle' => 'Subtitulo da noticia de teste com texto suficiente para a descricao.', 'status' => 'Publicado', 'published_at' => now()->subDay()]);

        $code = Artisan::call('seo:audit', ['--json' => true]);
        $out = json_decode(Artisan::output(), true);

        $paths = collect($out['pages'])->map(fn ($p) => parse_url($p['url'], PHP_URL_PATH) ?: '/');
        $this->assertTrue($paths->contains('/'));
        $this->assertTrue($paths->contains(fn ($p) => str_contains($p, '/noticias/noticia-teste') || str_contains($p, 'noticia-teste')));
        $this->assertTrue($paths->contains(fn ($p) => str_contains($p, 'IZ-1')));
        foreach ($out['pages'] as $p) {
            $this->assertSame(200, $p['status'], $p['url']);
            $this->assertGreaterThan(0, $p['title_length'], $p['url']);
            $this->assertGreaterThan(0, $p['description_length'], $p['url']);
            $this->assertSame(1, $p['h1_count'], $p['url']);
            $this->assertNotNull($p['canonical'], $p['url']);
            $this->assertSame([], $p['severe'], $p['url'].' '.json_encode($p['flags']));
        }
        $this->assertSame(0, $code, json_encode($out['summary']));
    }

    public function test_duplicate_titles_are_warned_not_severe(): void
    {
        $a = $this->page('/__t/dup-a', ['title' => 'Titulo repetido numa pagina']);
        $b = $this->page('/__t/dup-b', ['title' => 'Titulo repetido numa pagina', 'desc' => str_repeat('Outra descricao. ', 6)]);

        [$code, , $pages] = $this->audit([$a, $b]);

        $this->assertContains('TITULO_DUPLICADO', $pages[$a]['flags']);
        $this->assertContains('TITULO_DUPLICADO', $pages[$b]['flags']);
        $this->assertSame([], $pages[$a]['severe']);
        $this->assertSame(0, $code);
    }

    public function test_invalid_json_ld_is_severe(): void
    {
        $p = $this->page('/__t/ld-bad', ['jsonld' => ['{"@type": "Organization",']]);
        $ok = $this->page('/__t/ld-ok', ['jsonld' => ['{"@graph":[{"@type":"Organization"},{"@type":"WebSite"}]}']]);

        [$code, , $pages] = $this->audit([$p, $ok]);

        $this->assertContains('JSONLD_INVALIDO', $pages[$p]['severe']);
        $this->assertSame(['Organization', 'WebSite'], $pages[$ok]['jsonld'][0]['types']);
        $this->assertNotSame(0, $code);
    }

    public function test_h1_count_other_than_one_is_severe(): void
    {
        $p = $this->page('/__t/h1-two', ['h1' => 2]);
        $z = $this->page('/__t/h1-zero', ['h1' => 0]);

        [$code, , $pages] = $this->audit([$p, $z]);

        $this->assertSame(2, $pages[$p]['h1_count']);
        $this->assertContains('H1', $pages[$p]['severe']);
        $this->assertContains('H1', $pages[$z]['severe']);
        $this->assertNotSame(0, $code);
    }

    public function test_missing_canonical_is_severe_only_when_indexable(): void
    {
        $idx = $this->page('/__t/c-idx', ['canonical' => null]);
        $noidx = $this->page('/__t/c-noidx', ['canonical' => null, 'robots' => 'noindex, nofollow', 'title' => 'Outro titulo diferente aqui', 'desc' => str_repeat('Descricao distinta. ', 5)]);

        [$code, , $pages] = $this->audit([$idx, $noidx]);
        $this->assertContains('CANONICAL_AUSENTE', $pages[$idx]['severe']);
        $this->assertNotSame(0, $code);

        [$code, , $pages] = $this->audit([$noidx]);
        $this->assertTrue($pages[$noidx]['noindex']);
        $this->assertSame([], $pages[$noidx]['severe']);
        $this->assertSame(0, $code);
    }

    public function test_missing_title_description_and_non_200_are_severe_and_reported(): void
    {
        $t = $this->page('/__t/no-title', ['title' => null, 'desc' => null]);
        Route::get('/__t/boom', fn () => throw new \RuntimeException('falhou de propósito'));
        Route::get('/__t/gone', fn () => response('x', 404));

        [$code, , $pages] = $this->audit([$t, '/__t/boom', '/__t/gone']);

        $this->assertEqualsCanonicalizing(['TITULO_AUSENTE', 'DESCRICAO_AUSENTE'], array_values(array_intersect($pages[$t]['severe'], ['TITULO_AUSENTE', 'DESCRICAO_AUSENTE'])));
        $this->assertSame(404, $pages['/__t/gone']['status']);
        $this->assertContains('ESTADO', $pages['/__t/gone']['severe']);
        $this->assertContains('ESTADO', $pages['/__t/boom']['severe']);
        $this->assertNotSame(0, $code);
    }

    public function test_images_without_alt_are_counted_separately_from_empty_alt(): void
    {
        $p = $this->page('/__t/imgs', ['body' => '<img src="a.jpg"><img src="b.jpg" alt=""><img src="c.jpg" alt="Carro"><img src="d.jpg">']);

        [, , $pages] = $this->audit([$p]);

        $this->assertSame(2, $pages[$p]['images_without_alt']);
        $this->assertSame(1, $pages[$p]['images_empty_alt']);
        $this->assertContains('IMG_SEM_ALT', $pages[$p]['flags']);
    }

    public function test_console_output_has_table_and_summary(): void
    {
        $p = $this->page('/__t/console');

        $this->artisan('seo:audit', ['--url' => [$p]])
            ->expectsOutputToContain('/__t/console')
            ->expectsOutputToContain('Páginas auditadas: 1')
            ->assertExitCode(0);
    }

    public function test_command_does_not_write_to_the_database(): void
    {
        V3Vehicle::unguard();
        V3Vehicle::create(['reference' => 'IZ-9', 'brand' => 'Audi', 'model' => 'A3', 'show_online' => true]);
        V3Vehicle::reguard();
        NewsArticle::create(['title' => 'Noticia ro', 'slug' => 'noticia-ro', 'content' => '<p>x</p>', 'summary' => 'r', 'subtitle' => 'Subtitulo suficiente para a descricao da noticia.', 'status' => 'Publicado', 'published_at' => now()->subDay()]);

        $writes = [];
        $selects = 0;
        DB::listen(function ($q) use (&$writes, &$selects) {
            if (preg_match('/^\s*(insert|update|delete|replace|create|alter|drop)\b/i', $q->sql)) {
                $writes[] = $q->sql;
            } elseif (preg_match('/^\s*select\b/i', $q->sql)) {
                $selects++;
            }
        });

        Artisan::call('seo:audit', ['--json' => true]);
        $urls = collect(json_decode(Artisan::output(), true)['pages'])->pluck('url');

        $this->assertTrue($urls->contains(fn ($u) => str_contains($u, '/viaturas/audi/a3/IZ-9')));
        $this->assertTrue($urls->contains(fn ($u) => str_contains($u, '/noticias/noticia-ro')));
        $this->assertGreaterThan(0, $selects);
        $this->assertSame([], $writes);
    }

    public function test_exception_reason_is_captured_and_printed(): void
    {
        Route::get('/__t/boom2', fn () => throw new \RuntimeException('boom'));

        [$code, , $pages] = $this->audit(['/__t/boom2']);
        $this->assertSame(500, $pages['/__t/boom2']['status']);
        $this->assertStringContainsString('boom', $pages['/__t/boom2']['error']);
        $this->assertContains('ESTADO', $pages['/__t/boom2']['severe']);
        $this->assertNotSame(0, $code);

        $this->artisan('seo:audit', ['--url' => ['/__t/boom2']])->expectsOutputToContain('boom')->assertExitCode(1);
    }

    public function test_redirect_location_is_recorded(): void
    {
        Route::get('/__t/redir', fn () => redirect('/destino'));

        [, , $pages] = $this->audit(['/__t/redir']);
        $this->assertSame(302, $pages['/__t/redir']['status']);
        $this->assertStringEndsWith('/destino', $pages['/__t/redir']['redirect_to']);
    }

    public function test_duplicates_are_normalised_and_noscript_images_ignored(): void
    {
        $a = $this->page('/__t/n-a', ['title' => 'Titulo Repetido  Aqui', 'body' => '<noscript><img src="x.jpg"></noscript>']);
        $b = $this->page('/__t/n-b', ['title' => 'titulo repetido aqui', 'desc' => str_repeat('Outra descricao. ', 6)]);

        [, , $pages] = $this->audit([$a, $b]);
        $this->assertContains('TITULO_DUPLICADO', $pages[$a]['flags']);
        $this->assertContains('TITULO_DUPLICADO', $pages[$b]['flags']);
        $this->assertSame(0, $pages[$a]['images_without_alt']);
    }

    public function test_session_driver_is_overridden_during_run_and_restored(): void
    {
        $dir = sys_get_temp_dir().'/seo-audit-sess-'.uniqid();
        mkdir($dir);
        config(['session.driver' => 'file', 'session.files' => $dir]);
        app('session')->forgetDrivers();

        try {
            Artisan::call('seo:audit', ['--json' => true, '--url' => ['/']]);
            $this->assertSame([], array_values(array_diff(scandir($dir), ['.', '..'])));
            $this->assertSame('file', config('session.driver'));
        } finally {
            foreach (glob($dir.'/*') ?: [] as $f) {
                unlink($f);
            }
            rmdir($dir);
        }
    }
}
