<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\Page;
use App\Models\PageContent;
use App\Models\PageType;
use App\Models\Setting;
use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Caracterização do JSON-LD de todas as páginas públicas, escrita contra as vistas que montavam o JSON-LD à mão
 * (HEAD 34abe8b), antes de passarem a usar App\Support\StructuredData.
 *
 * O oráculo são os ficheiros tests/Fixtures/structured-data/<página>.json, gerados com as vistas antigas
 * (STRUCTURED_DATA_GOLDEN_WRITE=1 php artisan test --filter=StructuredDataCharacterizationTest). O URL base da
 * aplicação é guardado como "{APP}" para não depender do APP_URL.
 *
 * Regra: cada bloco antigo tem de continuar presente com todas as chaves e valores (o novo pode acrescentar chaves
 * e blocos). As únicas diferenças aceites estão em deliberateChanges(), cada uma com o motivo.
 */
class StructuredDataCharacterizationTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private const DIR = 'Fixtures/structured-data';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        Cache::flush();
        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');

        foreach ([
            'phone' => '+351 912 345 678', 'email' => 'geral@exemplo.pt', 'address' => 'Rua de Exemplo, 10 Porto',
            'facebook' => 'https://www.facebook.com/exemplo', 'insta' => 'https://www.instagram.com/exemplo/', 'vat_number' => '500000000',
        ] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }
        Setting::create(['title' => 'logo', 'label' => 'logo', 'type' => 'image', 'value' => 'settings/logo.png']);

        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ── Fixture ────────────────────────────────────────────────────────────

    private function child(PageType $type, array $fields): int
    {
        $p = Page::create(['title' => $fields['title'] ?? $fields['question'] ?? 'x', 'slug' => uniqid('c'), 'page_type_id' => $type->id]);
        foreach ($fields as $name => $value) {
            PageContent::create(['page_id' => $p->id, 'field_name' => $name, 'field_value' => $value]);
        }

        return $p->id;
    }

    private function cmsPage(PageType $type, string $slug, string $title, array $fields): Page
    {
        $page = Page::create(['title' => $title, 'slug' => $slug, 'page_type_id' => $type->id]);
        foreach ($fields as $name => $value) {
            PageContent::create(['page_id' => $page->id, 'field_name' => $name, 'field_value' => $value]);
        }

        return $page;
    }

    /** @return array<string, string> nome do ficheiro => caminho */
    private function fixture(): array
    {
        $type = PageType::create(['name' => 'Serviço']);
        $this->cmsPage($type, 'homepage', 'Home', []);
        $this->cmsPage($type, 'importacoes', 'Importações', [
            'title' => 'Importe o seu carro da Europa',
            'subtitle' => 'Tratamos de todo o processo por si.',
            'process_import' => json_encode([
                $this->child($type, ['title' => 'Escolha da viatura', 'content' => '<p>Ajudamos a escolher.</p>']),
                $this->child($type, ['title' => 'Transporte & entrega', 'content' => '<p>Trazemos até si.</p>']),
            ]),
            'enum_faq' => json_encode([
                $this->child($type, ['question' => 'Quanto tempo demora?', 'answer' => '<p>Depende do <strong>país</strong>.</p>', 'order' => '2']),
                $this->child($type, ['question' => 'Posso financiar?', 'answer' => '<p>Sim.</p>', 'order' => '1']),
            ]),
        ]);
        $this->cmsPage($type, 'legalizacao-automovel', 'Legalização Automóvel', [
            'subtitle' => 'Processo gerido do início ao fim.',
            'content' => '<p>Tratamos da legalização.</p>',
            'enum' => json_encode([
                $this->child($type, ['title' => 'Número de homologação', 'content' => '<p>Pedido ao IMT.</p>']),
                $this->child($type, ['title' => 'Inspeção B', 'content' => '<p>Modelo 112.</p>']),
            ]),
        ]);
        $this->cmsPage($type, 'venda-automovel', 'Venda', ['subtitle' => 'Viaturas para venda.', 'enum' => json_encode([])]);
        $this->cmsPage($type, 'consignacao-automovel', 'Consignação', ['subtitle' => 'Vendemos por si.']);
        $this->cmsPage($type, 'vendemos-o-seu-carro', 'Retomas', ['title' => 'Vendemos o seu carro']);

        $stock = V3Vehicle::create([
            'reference' => 'V3-2026-042', 'brand' => 'BMW', 'model' => 'Série 3', 'version' => '320d Pack M',
            'year' => 2020, 'kilometers' => 85000, 'fuel' => 'diesel', 'color' => 'Preto',
            'power' => 190, 'cylinder_capacity' => 1995, 'asking_price' => 27900.4,
            'status' => 'em_stock', 'show_online' => true,
        ]);
        V3VehiclePhoto::create(['v3_vehicle_id' => $stock->id, 'path' => 'vehicles/a.jpg', 'order_position' => 1, 'is_cover' => false]);
        V3VehiclePhoto::create(['v3_vehicle_id' => $stock->id, 'path' => 'vehicles/b.jpg', 'order_position' => 2, 'is_cover' => true]);
        V3Vehicle::create([
            'reference' => 'V3-2026-043', 'brand' => 'Audi', 'model' => 'A4', 'asking_price' => 20000, 'discount_price' => 18500,
            'status' => 'em_stock', 'show_online' => true,
        ]);
        V3Vehicle::create([
            'reference' => 'V3-2026-044', 'brand' => 'Mercedes', 'model' => 'Classe C', 'asking_price' => 30000,
            'status' => 'vendido', 'show_online' => true,
        ]);

        NewsArticle::create([
            'title' => 'ISV & "custos" <b>2026</b>', 'slug' => 'isv-custos', 'subtitle' => '<p>Guia curto sobre o <strong>ISV</strong>.</p>',
            'content' => '<p>Corpo.</p>', 'status' => 'Publicado', 'published_at' => Carbon::parse('2026-03-10 09:30:00'),
            'cover_image' => 'news/capa.jpg', 'seo_description' => 'Tudo sobre o ISV.',
        ]);
        NewsArticle::create([
            'title' => 'Sem capa nem data', 'slug' => 'sem-capa', 'subtitle' => '<p>Resumo.</p>',
            'content' => '<p>Corpo.</p>', 'status' => 'Publicado', 'published_at' => null, 'cover_image' => null,
        ]);

        return [
            'home' => route('frontend.home'),
            'import' => route('frontend.import'),
            'legalization' => route('frontend.legalization'),
            'selling' => route('frontend.selling'),
            'consignment' => route('frontend.consignment'),
            'consignment-form' => route('consignment.evaluation'),
            'trade-in' => route('frontend.trade-in'),
            'cost-simulator' => route('frontend.cost-simulator'),
            'form-import' => route('frontend.form-import'),
            'legalization-form' => route('frontend.legalization-form'),
            'vehicles-list' => route('vehicles.list'),
            'vehicle-stock' => route('vehicles.details', ['brand' => 'bmw', 'model' => Str::slug('Série 3'), 'id' => 'V3-2026-042']),
            'vehicle-discount' => route('vehicles.details', ['brand' => 'audi', 'model' => 'a4', 'id' => 'V3-2026-043']),
            'vehicle-sold' => route('vehicles.details', ['brand' => 'mercedes', 'model' => Str::slug('Classe C'), 'id' => 'V3-2026-044']),
            'news' => route('frontend.news'),
            'news-article' => route('frontend.news-details', 'isv-custos'),
            'news-article-bare' => route('frontend.news-details', 'sem-capa'),
            'privacy' => route('frontend.privacy'),
            'terms' => route('frontend.terms'),
        ];
    }

    // ── Utilitários ────────────────────────────────────────────────────────

    /** Blocos JSON-LD da página, com o URL base trocado por "{APP}". */
    private function blocks(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => $this->normalize(json_decode($json, true, 512, JSON_THROW_ON_ERROR)), $m[1]);
    }

    private function normalize(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->normalize($v), $value);
        }
        if (is_string($value)) {
            $base = rtrim(url('/'), '/');

            return str_starts_with($value, $base) ? '{APP}'.substr($value, strlen($base)) : $value;
        }

        return $value;
    }

    /**
     * Diferenças deliberadas em relação às vistas antigas (aplicadas ao oráculo antes de comparar), por página.
     * Cada entrada: [página, função que recebe e devolve os blocos antigos, motivo].
     *
     * @return array<int, array{0: string, 1: callable, 2: string}>
     */
    private function deliberateChanges(): array
    {
        return [];
    }

    /** O novo contém tudo o que o antigo tinha: as mesmas chaves com os mesmos valores (listas: mesmo tamanho). */
    private function assertPreserved(mixed $old, mixed $new, string $path): void
    {
        if (! is_array($old)) {
            $this->assertSame($old, $new, "Valor alterado em $path");

            return;
        }
        $this->assertIsArray($new, "Esperava um objeto/lista em $path");
        if (array_is_list($old)) {
            $this->assertTrue(array_is_list($new), "Esperava uma lista em $path");
            $this->assertCount(count($old), $new, "Tamanho da lista alterado em $path");
        }
        foreach ($old as $key => $value) {
            $this->assertArrayHasKey($key, $new, "Chave perdida: $path.$key");
            $this->assertPreserved($value, $new[$key], "$path.$key");
        }
    }

    public function test_every_old_json_ld_block_is_preserved(): void
    {
        $pages = $this->fixture();
        $write = (bool) getenv('STRUCTURED_DATA_GOLDEN_WRITE');
        $dir = base_path('tests/'.self::DIR);
        $changes = collect($this->deliberateChanges())->groupBy(0);

        foreach ($pages as $name => $url) {
            $blocks = $this->blocks($url);
            $file = "$dir/$name.json";

            if ($write) {
                is_dir($dir) || mkdir($dir, 0755, true);
                file_put_contents($file, json_encode($blocks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

                continue;
            }

            $this->assertFileExists($file, "Falta o oráculo de $name");
            $old = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            foreach ($changes->get($name, []) as [, $change]) {
                $old = $change($old);
            }

            // Cada bloco antigo encontra o seu par pelo @type (na mesma ordem relativa).
            $byType = collect($blocks)->groupBy(fn ($b) => json_encode($b['@type'] ?? null));
            foreach (collect($old)->groupBy(fn ($b) => json_encode($b['@type'] ?? null)) as $type => $oldBlocks) {
                $newBlocks = $byType->get($type, collect())->values();
                $this->assertCount($oldBlocks->count(), $newBlocks, "$name: número de blocos $type alterado");
                foreach ($oldBlocks->values() as $i => $oldBlock) {
                    $this->assertPreserved($oldBlock, $newBlocks[$i], "$name:$type#$i");
                }
            }
        }

        if ($write) {
            $this->markTestIncomplete('Oráculos escritos em tests/'.self::DIR);
        }
    }
}
