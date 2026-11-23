<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Detalhe público de viatura (/viaturas/{marca}/{modelo}/{referência}) no layout iz.
 * Os testes de caracterização (JSON-LD, SEO, 404) foram escritos contra a página antiga
 * (vehicles-detail-desktop/-mobile + modais) e têm de continuar a passar com a nova.
 */
class IzVehicleDetailTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');
        foreach (['address', 'email', 'facebook', 'insta', 'phone', 'vat_number'] as $label) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => '+351928459346']);
        }
        Setting::create(['title' => 'logo', 'label' => 'logo', 'type' => 'image', 'value' => 'settings/logo.png']);

        // O controlador usa FIELD() (MySQL) nas viaturas recentes; emulado no SQLite.
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });
    }

    /** Viatura completa: preço público, foto de capa (a 2.ª) e todos os campos do JSON-LD. */
    private function fullVehicle(array $attrs = [], bool $photos = true): V3Vehicle
    {
        $v = V3Vehicle::create($attrs + [
            'reference' => 'V3-2026-042', 'brand' => 'BMW', 'model' => 'Série 3', 'version' => '320d Pack M',
            'year' => 2020, 'kilometers' => 85000, 'fuel' => 'diesel', 'color' => 'Preto',
            'power' => 190, 'cylinder_capacity' => 1995, 'asking_price' => 27900.4,
            'status' => 'em_stock', 'show_online' => true,
        ]);
        if ($photos) {
            V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'vehicles/a.jpg', 'order_position' => 1, 'is_cover' => false, 'focal_x' => 30, 'focal_y' => 60]);
            V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'vehicles/b.jpg', 'order_position' => 2, 'is_cover' => true]);
        }

        return $v;
    }

    private function url(V3Vehicle $v): string
    {
        return route('vehicles.details', ['brand' => Str::slug($v->brand), 'model' => Str::slug($v->model), 'id' => $v->reference]);
    }

    private function page(V3Vehicle $v): string
    {
        return $this->get($this->url($v))->assertOk()->getContent();
    }

    private function main(string $html): string
    {
        return Str::between($html, '<main', '</main>');
    }

    /** @return array<int, array<string, mixed>> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }

    private function block(array $blocks, string $type): ?array
    {
        $found = array_values(array_filter($blocks, fn ($b) => ($b['@type'] ?? null) === $type));

        return $found[0] ?? null;
    }

    // ── Caracterização (escrita contra a página antiga) ────────────────────

    public function test_characterization_car_json_ld_is_unchanged(): void
    {
        $v = $this->fullVehicle();
        $url = $this->url($v);
        $blocks = $this->jsonLd($this->page($v));

        $this->assertSame(1, count(array_filter($blocks, fn ($b) => ($b['@type'] ?? null) === 'Car')));
        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            'name' => 'BMW Série 3 320d Pack M',
            'brand' => ['@type' => 'Brand', 'name' => 'BMW'],
            'model' => 'Série 3',
            'image' => asset('storage/vehicles/b.jpg'),
            'url' => $url,
            'itemCondition' => 'https://schema.org/UsedCondition',
            'vehicleConfiguration' => '320d Pack M',
            'vehicleModelDate' => '2020',
            'mileageFromOdometer' => ['@type' => 'QuantitativeValue', 'value' => 85000, 'unitCode' => 'KMT'],
            'fuelType' => 'Diesel',
            'color' => 'Preto',
            'productID' => 'V3-2026-042',
            'engineDisplacement' => ['@type' => 'QuantitativeValue', 'value' => 1995, 'unitCode' => 'CMQ'],
            'vehicleEngine' => ['@type' => 'EngineSpecification', 'enginePower' => ['@type' => 'QuantitativeValue', 'value' => 190, 'unitCode' => 'BHP']],
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'price' => '27900',
                'priceCurrency' => 'EUR',
                'itemCondition' => 'https://schema.org/UsedCondition',
                'availability' => 'https://schema.org/InStock',
                'seller' => ['@type' => 'AutoDealer', '@id' => 'https://izzycar.pt/#autodealer', 'name' => 'Izzycar'],
            ],
        ], $this->block($blocks, 'Car'));
    }

    public function test_characterization_breadcrumb_json_ld_is_unchanged(): void
    {
        $v = $this->fullVehicle();
        $blocks = $this->jsonLd($this->page($v));

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Carros Usados', 'item' => url('/viaturas')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'BMW Série 3 320d Pack M 2020', 'item' => $this->url($v)],
            ],
        ], $this->block($blocks, 'BreadcrumbList'));
    }

    public function test_characterization_minimal_vehicle_json_ld(): void
    {
        // Sem fotos, sem versão/ano/km/combustível/cor/cilindrada/potência: só os campos fixos + logótipo.
        $v = V3Vehicle::create([
            'reference' => 'V3-2026-007', 'brand' => 'Audi', 'model' => 'A4',
            'asking_price' => 15000, 'status' => 'em_stock', 'show_online' => true,
        ]);
        $url = $this->url($v);
        $blocks = $this->jsonLd($this->page($v));

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            'name' => 'Audi A4',
            'brand' => ['@type' => 'Brand', 'name' => 'Audi'],
            'model' => 'A4',
            'image' => asset('img/logo-transparente.jpeg'),
            'url' => $url,
            'itemCondition' => 'https://schema.org/UsedCondition',
            'productID' => 'V3-2026-007',
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'price' => '15000',
                'priceCurrency' => 'EUR',
                'itemCondition' => 'https://schema.org/UsedCondition',
                'availability' => 'https://schema.org/InStock',
                'seller' => ['@type' => 'AutoDealer', '@id' => 'https://izzycar.pt/#autodealer', 'name' => 'Izzycar'],
            ],
        ], $this->block($blocks, 'Car'));
        $this->assertSame('Audi A4', $this->block($blocks, 'BreadcrumbList')['itemListElement'][2]['name']);
    }

    public function test_characterization_seo_meta_is_unchanged(): void
    {
        $v = $this->fullVehicle();
        $url = $this->url($v);
        $html = $this->page($v);
        $desc = 'BMW Série 3 320d Pack M à venda na Izzycar. Ano 2020. 85.000 km. Diesel. 27.900 €. Carros usados de qualidade em Portugal.';
        $og = 'BMW Série 3 320d Pack M 2020 | Izzycar';
        $img = asset('storage/vehicles/b.jpg');

        $this->assertStringContainsString('<title>BMW Série 3 320d Pack M 2020 Usado à Venda | Izzycar</title>', $html);
        $this->assertMatchesRegularExpression('#<meta name="description" content="'.preg_quote(e($desc), '#').'"#', $html);
        $this->assertMatchesRegularExpression('#<link rel="canonical" href="'.preg_quote($url, '#').'"#', $html);
        foreach ([
            'og:type' => 'product', 'og:locale' => 'pt_PT', 'og:site_name' => 'Izzycar', 'og:url' => $url,
            'og:title' => $og, 'og:description' => $desc, 'og:image' => $img, 'og:image:secure_url' => $img,
            'og:image:width' => '1200', 'og:image:height' => '630', 'og:image:alt' => 'BMW Série 3 320d Pack M',
        ] as $prop => $content) {
            $this->assertMatchesRegularExpression('#<meta property="'.preg_quote($prop, '#').'"\s+content="'.preg_quote(e($content), '#').'"#', $html, $prop);
        }
        foreach ([
            'twitter:card' => 'summary_large_image', 'twitter:title' => $og, 'twitter:description' => $desc, 'twitter:image' => $img,
        ] as $name => $content) {
            $this->assertMatchesRegularExpression('#<meta name="'.preg_quote($name, '#').'"\s+content="'.preg_quote(e($content), '#').'"#', $html, $name);
        }
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_characterization_unknown_or_hidden_vehicles_are_404(): void
    {
        $v = $this->fullVehicle();
        $hidden = $this->fullVehicle(['reference' => 'V3-2026-043', 'show_online' => false], false);

        $this->get(route('vehicles.details', ['brand' => 'bmw', 'model' => 'serie-3', 'id' => 'NAO-EXISTE']))->assertNotFound();
        $this->get(route('vehicles.details', ['brand' => 'audi', 'model' => 'serie-3', 'id' => $v->reference]))->assertNotFound();
        $this->get(route('vehicles.details', ['brand' => 'bmw', 'model' => 'x1', 'id' => $v->reference]))->assertNotFound();
        $this->get($this->url($hidden))->assertNotFound();
    }
}
