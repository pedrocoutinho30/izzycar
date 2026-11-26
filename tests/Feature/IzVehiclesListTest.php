<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use App\Support\VehicleCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Listagem pública de viaturas no layout iz: uma só view responsiva, cartão partilhado e filtros GET. */
class IzVehiclesListTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    /** Chaves do JSON de /viaturas-filtradas, copiadas do VehiclesController::filteredVehicles. */
    private const JSON_KEYS = ['id', 'reference', 'brand', 'model', 'sub_model', 'version', 'year', 'fuel', 'kilometers',
        'asking_price', 'discount_price', 'status', 'cover_url', 'cover_focal_x', 'cover_focal_y', 'url'];

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        foreach (['address', 'email', 'facebook', 'insta', 'phone', 'vat_number'] as $label) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => '+351928459346']);
        }
        Setting::create(['title' => 'logo', 'label' => 'logo', 'type' => 'image', 'value' => 'settings/logo.png']);
    }

    private function vehicle(array $attrs = [], ?string $cover = null): V3Vehicle
    {
        $v = V3Vehicle::create($attrs + [
            'reference' => V3Vehicle::generateReference(), 'brand' => 'BMW', 'model' => 'Série 3',
            'status' => 'em_stock', 'show_online' => true,
        ]);
        if ($cover) {
            V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => $cover, 'order_position' => 1, 'is_cover' => true]);
        }

        return $v;
    }

    private function listing(array $query = []): string
    {
        return $this->get(route('vehicles.list', $query))->assertOk()->getContent();
    }

    private function main(string $html): string
    {
        return Str::between($html, '<main', '</main>');
    }

    public function test_listing_is_one_responsive_view_on_the_new_layout(): void
    {
        $this->vehicle();
        $html = $this->listing();

        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertMatchesRegularExpression('#<script src="[^"]*js/izzy-vehicles\.js[^"]*" defer></script>#', $html);
        $this->assertStringNotContainsString('desktop-only', $html);
        $this->assertStringNotContainsString('mobile-only', $html);
        $this->assertStringNotContainsString('jquery', strtolower($html));
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString(e(__('vehicles.page.title')), $html);
    }

    public function test_only_vehicles_shown_online_get_a_card(): void
    {
        $this->vehicle(['brand' => 'Audi', 'model' => 'A4']);
        $this->vehicle(['brand' => 'Volvo', 'model' => 'XC40']);
        $this->vehicle(['brand' => 'Escondida', 'model' => 'X', 'show_online' => false]);

        $main = $this->main($this->listing());

        $this->assertSame(2, substr_count($main, 'class="iz-veh-card"'));
        $this->assertStringContainsString('Audi A4', $main);
        $this->assertStringContainsString('Volvo XC40', $main);
        $this->assertStringNotContainsString('Escondida', $main);
    }

    public function test_card_links_to_details_with_slugs_and_reference(): void
    {
        $v = $this->vehicle(['brand' => 'Mercedes-Benz', 'model' => 'Classe C']);

        $html = $this->listing();

        $this->assertStringContainsString('href="'.route('vehicles.details', ['brand' => 'mercedes-benz', 'model' => 'classe-c', 'id' => $v->reference]).'"', $html);
    }

    public function test_cover_photo_has_lazy_loading_and_dimensions(): void
    {
        $this->vehicle([], 'v3-vehicles/1/capa.jpg');

        $html = $this->listing();

        $this->assertMatchesRegularExpression('#<img src="[^"]*storage/v3-vehicles/1/capa\.jpg"[^>]*alt="BMW Série 3"[^>]*width="\d+" height="\d+"[^>]*loading="lazy"#u', $html);
    }

    public function test_vehicle_without_cover_photo_renders_a_placeholder(): void
    {
        $this->vehicle(['brand' => 'Volvo', 'model' => 'XC40', 'asking_price' => null, 'year' => null, 'kilometers' => null, 'fuel' => null]);

        $main = $this->main($this->listing());
        $card = Str::between($main, '<article class="iz-veh-card">', '</article>');

        $this->assertStringContainsString('iz-veh-card__placeholder', $card);
        $this->assertStringContainsString(e(__('vehicles.card.no_photo')), $card);
        $this->assertStringContainsString('<h3 class="iz-veh-card__title iz-clamp-2">Volvo XC40</h3>', $card);
        $this->assertStringNotContainsString('iz-veh-card__price', $card);
        $this->assertStringNotContainsString('iz-veh-card__specs', $card);
        $this->assertStringNotContainsString('no-image.png', $main);
        $this->assertStringNotContainsString('<img', $main);
    }

    public function test_reserved_and_sold_show_their_status_and_hide_the_price(): void
    {
        $this->vehicle(['brand' => 'Audi', 'model' => 'A4', 'asking_price' => 21000, 'status' => 'reservado']);
        $this->vehicle(['brand' => 'Audi', 'model' => 'A6', 'asking_price' => 33000, 'status' => 'vendido']);
        $this->vehicle(['brand' => 'Audi', 'model' => 'Q3', 'asking_price' => 18500]);

        $main = $this->main($this->listing());

        $this->assertStringContainsString('>'.e(__('vehicles.status.reservado')).'<', $main);
        $this->assertStringContainsString('>'.e(__('vehicles.status.vendido')).'<', $main);
        $this->assertStringNotContainsString(e(iz_money(21000)), $main);
        $this->assertStringNotContainsString(e(iz_money(33000)), $main);
        $this->assertStringContainsString(e(iz_money(18500)), $main);
    }

    public function test_price_is_formatted_the_portuguese_way(): void
    {
        $this->vehicle(['asking_price' => 18500, 'kilometers' => 32000, 'year' => 2021, 'fuel' => 'Diesel']);

        $main = $this->main($this->listing());

        $this->assertSame("18\u{a0}500\u{a0}€", iz_money(18500));
        $this->assertStringContainsString(e(iz_money(18500)), $main);
        $this->assertStringNotContainsString('€18,500', $main);
        $this->assertStringNotContainsString('18,500', $main);
        $this->assertStringContainsString(e(iz_number(32000)), $main);
        $this->assertStringContainsString('2021', $main);
        $this->assertStringContainsString('Diesel', $main);
    }

    public function test_long_title_stays_inside_the_two_line_clamp(): void
    {
        $version = mb_substr(str_repeat('Edição especial ', 10), 0, 108);
        $title = 'BMW Série 3 '.$version;
        $this->assertSame(120, mb_strlen($title));
        $this->vehicle(['version' => $version]);

        $main = $this->main($this->listing());

        $this->assertMatchesRegularExpression('#<h3 class="[^"]*iz-clamp-2[^"]*"[^>]*>\s*'.preg_quote(e($title), '#').'\s*</h3>#u', $main);
    }

    public function test_filter_form_is_a_plain_get_form_with_the_controller_param_names(): void
    {
        $this->vehicle(['brand' => 'BMW', 'model' => 'X1', 'year' => 2020, 'fuel' => 'Diesel']);
        $this->vehicle(['brand' => 'Audi', 'model' => 'A4', 'year' => 2019, 'fuel' => 'Gasolina']);

        $html = $this->listing();

        $this->assertMatchesRegularExpression('#<form[^>]*method="get"[^>]*action="'.preg_quote(route('vehicles.list'), '#').'"#', $html);
        foreach (['brand', 'model', 'year', 'fuel'] as $name) {
            $this->assertMatchesRegularExpression('#<label for="iz-veh-'.$name.'"[^>]*>[^<]+</label>#', $html);
            $this->assertMatchesRegularExpression('#<select name="'.$name.'" id="iz-veh-'.$name.'"#', $html);
        }
        $this->assertStringContainsString('<option value="Audi">Audi</option>', $html);
        $this->assertStringContainsString('<option value="2020">2020</option>', $html);
        $this->assertStringContainsString('<option value="Gasolina">Gasolina</option>', $html);
        $this->assertMatchesRegularExpression('#<button[^>]*type="submit"#', $html);
    }

    public function test_get_filters_render_filtered_results_with_selected_values(): void
    {
        $this->vehicle(['brand' => 'BMW', 'model' => 'X1']);
        $this->vehicle(['brand' => 'Audi', 'model' => 'A4']);

        $main = $this->main($this->listing(['brand' => 'BMW']));

        $this->assertSame(1, substr_count($main, 'class="iz-veh-card"'));
        $this->assertStringContainsString('<option value="BMW" selected', $main);
        $this->assertStringNotContainsString('Audi A4', $main);
        $this->assertStringContainsString('href="'.route('vehicles.list').'"', $main); // limpar filtros
        $this->assertStringContainsString(e(trans_choice('vehicles.count', 1)), $main);
    }

    public function test_filtered_page_marks_the_form_and_keeps_a_path_to_the_full_list(): void
    {
        $this->vehicle(['brand' => 'BMW', 'model' => 'X1']);
        $this->vehicle(['brand' => 'Audi', 'model' => 'A4']);

        $filtered = $this->main($this->listing(['brand' => 'BMW']));

        // O JS recarrega a página ao voltar a "todos" quando a página já vem filtrada (listas incompletas).
        $this->assertMatchesRegularExpression('#<form[^>]*method="get"[^>]*data-veh-form data-initial-filtered="1"#', $filtered);
        $this->assertStringContainsString('<option value="">'.e(__('vehicles.filters.all_brands')).'</option>', $filtered);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('vehicles.list'), '#').'"[^>]*data-veh-clear>#', $filtered);
        $this->assertStringNotContainsString('<option value="Audi">', $filtered);

        // O link de limpar leva à lista sem filtros, que volta a ter todas as marcas e não tem o marcador.
        $full = $this->main($this->listing());
        $this->assertStringContainsString('<option value="Audi">Audi</option>', $full);
        $this->assertStringContainsString('<option value="BMW">BMW</option>', $full);
        $this->assertStringNotContainsString('data-initial-filtered', $full);
    }

    public function test_zero_price_is_not_shown(): void
    {
        $this->vehicle(['brand' => 'Fiat', 'model' => 'Panda', 'asking_price' => 0]);

        $main = $this->main($this->listing());

        $this->assertStringContainsString('Fiat Panda', $main);
        $this->assertStringNotContainsString('iz-veh-card__price', $main);
    }

    public function test_empty_result_state(): void
    {
        $this->vehicle(['brand' => 'BMW']);

        $main = $this->main($this->listing(['brand' => 'Inexistente']));

        $this->assertSame(0, substr_count($main, 'class="iz-veh-card"'));
        $this->assertMatchesRegularExpression('#<div class="iz-veh-empty"[^>]*data-veh-empty>#', $main); // visível (sem hidden)
        $this->assertStringContainsString(e(__('vehicles.empty.filtered')), $main);
        $this->assertStringContainsString(e(__('vehicles.filters.clear')), $main);
    }

    public function test_empty_listing_without_filters(): void
    {
        $main = $this->main($this->listing());

        $this->assertStringContainsString(e(__('vehicles.empty.none')), $main);
        $this->assertStringContainsString('href="'.route('frontend.form-import').'"', $main);
    }

    public function test_filtered_endpoint_keeps_the_json_shape(): void
    {
        $bmw = $this->vehicle(['brand' => 'BMW', 'model' => 'X1', 'asking_price' => 18500, 'year' => 2020, 'kilometers' => 1000, 'fuel' => 'Diesel'], 'v3-vehicles/1/capa.jpg');
        $this->vehicle(['brand' => 'Audi', 'model' => 'A4']);

        $json = $this->getJson('/viaturas-filtradas?brand=BMW')->assertOk()->json();

        $this->assertCount(1, $json);
        $this->assertSame(self::JSON_KEYS, array_keys($json[0]));
        $this->assertSame($bmw->reference, $json[0]['reference']);
        $this->assertSame(asset('storage/v3-vehicles/1/capa.jpg'), $json[0]['cover_url']);
        $this->assertSame(route('vehicles.details', ['brand' => 'bmw', 'model' => 'x1', 'id' => $bmw->reference]), $json[0]['url']);
    }

    public function test_view_adds_no_queries_and_unknown_params_hit_the_same_cache(): void
    {
        $this->vehicle([], 'v3-vehicles/1/capa.jpg');
        $this->listing();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->listing(['utm_source' => 'x', 'gclid' => 'y', 'page' => 2, 'sort' => 'price']);
        $n = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'v3_vehicle'))->count();
        DB::disableQueryLog();

        $this->assertSame(0, $n);
        $this->assertNotNull(Cache::get(VehicleCache::key('vehicles_'.md5(json_encode([])))));
    }

    public function test_seo_keeps_title_canonical_and_breadcrumb_json_ld(): void
    {
        $html = $this->listing(['brand' => 'BMW']);

        $this->assertStringContainsString('<title>Carros Usados em Portugal | Compra e Venda | Izzycar</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('vehicles.list').'"', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        $this->assertStringContainsString('"item":"'.route('vehicles.list').'"', $html);
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_old_device_partials_are_no_longer_included(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $code = file_get_contents($file->getPathname());
            $this->assertStringNotContainsString('frontend.vehicles-list-desktop', $code, $file->getPathname());
            $this->assertStringNotContainsString('frontend.vehicles-list-mobile', $code, $file->getPathname());
        }
        $this->assertStringNotContainsString('vehicles-list-', file_get_contents(resource_path('views/frontend/vehicles-list.blade.php')));
    }

    /** Página aberta já filtrada: o select de modelo também tem de recarregar ao voltar a "Todas". */
    public function test_vehicles_js_wraps_the_model_select_like_the_other_filters(): void
    {
        $js = file_get_contents(public_path('js/izzy-vehicles.js'));

        foreach (['brand', 'model', 'year', 'fuel'] as $name) {
            $this->assertStringContainsString("onChange(sel.$name,", $js, "sel.$name sem onChange");
        }
        $this->assertStringNotContainsString("sel.model.addEventListener('change'", $js);
    }
}
