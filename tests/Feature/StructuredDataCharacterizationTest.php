<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\StructuredDataFixture;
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
    use StructuredDataFixture;

    private const DIR = 'Fixtures/structured-data';

    protected function setUp(): void
    {
        parent::setUp();
        // O oráculo guarda o URL base como "{APP}": fixa-o para o resultado não depender do APP_URL do ambiente.
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        URL::forceScheme('http');
        $this->setUpStructuredDataFixture();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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
        // Muda um campo de todos os blocos de um @type: $fn recebe o bloco e devolve-o alterado.
        $onType = fn (string $type, callable $fn) => fn (array $blocks) => array_map(
            fn ($b) => ($b['@type'] ?? null) === $type ? $fn($b) : $b,
            $blocks
        );
        // asset() devolve "/storage/…" quando ASSET_URL não está definido: no JSON-LD os URLs passam a absolutos.
        $absolute = fn (string $path) => str_starts_with($path, '/') ? '{APP}'.$path : $path;
        $sameAs = ['https://www.facebook.com/exemplo', 'https://www.instagram.com/exemplo/'];

        return [
            ['cost-simulator', $onType('WebApplication', function ($b) use ($sameAs) {
                $b['provider']['sameAs'] = $sameAs;

                return $b;
            }), 'O simulador tinha as redes sociais escritas à mão; passam a vir das definições, como nas outras páginas e no rodapé.'],
            ...array_map(fn ($page) => [$page, $onType('Car', function ($b) use ($absolute) {
                $b['image'] = $absolute($b['image']);

                return $b;
            }), 'Imagem da viatura com URL absoluto (era relativo sem ASSET_URL).'], ['vehicle-stock', 'vehicle-discount']),
            // Fix 1 da revisão: o BreadcrumbList passa a ser o trilho visível ($crumbs partilhado pela vista e pelo JSON-LD).
            ...array_map(fn ($c) => [$c[0], $onType('BreadcrumbList', function ($b) use ($c) {
                $b['itemListElement'][1]['name'] = $c[1];

                return $b;
            }), 'Nome do 2.º nível igual ao trilho visível ("'.$c[1].'", antes com maiúsculas de título).'], [
                ['import', 'Importação automóvel'], ['legalization', 'Legalização automóvel'], ['selling', 'Venda automóvel'],
            ]),
            ['consignment', function (array $blocks) {
                $service = collect($blocks)->firstWhere('@type', 'Service');
                $crumbs = $service['breadcrumb'];
                $crumbs['itemListElement'][1]['name'] = 'Consignação automóvel';
                $blocks = array_map(function ($b) {
                    unset($b['breadcrumb']);

                    return $b;
                }, $blocks);

                return [...$blocks, ['@context' => 'https://schema.org'] + $crumbs];
            }, 'breadcrumb não é propriedade de Service: o trilho passa a bloco BreadcrumbList próprio, com o nome visível.'],
            ['vehicles-list', $onType('BreadcrumbList', function ($b) {
                $b['itemListElement'][1]['name'] = 'Viaturas';

                return $b;
            }), 'Trilho visível: "Viaturas" (antes "Carros Usados").'],
            ...array_map(fn ($c) => [$c[0], $onType('BreadcrumbList', function ($b) use ($c) {
                $b['itemListElement'][1]['name'] = 'Viaturas';
                $b['itemListElement'][2]['name'] = $c[1];

                return $b;
            }), 'Trilho visível: "Viaturas" e o título da ficha (marca, modelo, submodelo, versão; sem o ano).'], [
                ['vehicle-stock', 'BMW Série 3 320d Pack M'], ['vehicle-discount', 'Audi A4'], ['vehicle-sold', 'Mercedes Classe C'],
            ]),
            ['form-import', $onType('ContactPage', function ($b) {
                $b['breadcrumb']['itemListElement'] = [
                    $b['breadcrumb']['itemListElement'][0],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Importação automóvel', 'item' => '{APP}/importacao'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => 'Pedir proposta de importação', 'item' => $b['url']],
                ];

                return $b;
            }), 'Trilho visível de 3 níveis (Início › Importação automóvel › Pedir proposta de importação); antes 2 níveis com "Pedido de Cotação".'],
            ['news-article', $onType('Article', function ($b) use ($absolute) {
                $b['image']['url'] = $absolute($b['image']['url']);

                return $b;
            }), 'Imagem do artigo com URL absoluto.'],
            ['news-article-bare', $onType('Article', function ($b) use ($absolute) {
                $b['image'] = ['@type' => 'ImageObject', 'url' => $absolute($b['image']['url'])];

                return $b;
            }), 'Sem capa, a imagem é o logótipo (483x487): deixam de ser declaradas as medidas 1200x630, que eram falsas.'],
        ];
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
