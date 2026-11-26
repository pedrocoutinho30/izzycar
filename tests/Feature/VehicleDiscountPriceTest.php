<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\V3Vehicle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Preço com desconto das viaturas: modelo, BO, cartão, detalhe, JSON-LD e filtro de preço máximo. */
class VehicleDiscountPriceTest extends TestCase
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
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });
    }

    private function vehicle(array $attrs = []): V3Vehicle
    {
        return V3Vehicle::create($attrs + [
            'reference' => V3Vehicle::generateReference(), 'brand' => 'BMW', 'model' => 'X1',
            'year' => 2021, 'kilometers' => 30000, 'fuel' => 'Diesel', 'asking_price' => 20000,
            'status' => 'em_stock', 'show_online' => true,
        ]);
    }

    public function test_model_helpers(): void
    {
        $v = $this->vehicle(['discount_price' => 18000]);
        $this->assertTrue($v->hasDiscount());
        $this->assertSame(18000.0, $v->currentPrice());
        $this->assertSame(10, $v->discountPercent());

        foreach ([null, 0, 20000, 25000] as $invalid) {
            $w = $this->vehicle(['discount_price' => $invalid]);
            $this->assertFalse($w->hasDiscount(), (string) $invalid);
            $this->assertSame(20000.0, $w->currentPrice());
            $this->assertSame(0, $w->discountPercent());
        }
    }

    public function test_backoffice_saves_and_validates_the_discount_price(): void
    {
        $admin = $this->backofficeUser('admin');
        $v = $this->vehicle();
        $url = route('admin.v3.vehicles.save-general', $v->id);

        $this->actingAs($admin)->postJson($url, ['brand' => 'BMW', 'asking_price' => 20000, 'discount_price' => 18500])->assertOk();
        $this->assertSame(18500.0, $v->fresh()->discount_price);

        $this->actingAs($admin)->postJson($url, ['brand' => 'BMW', 'asking_price' => 20000, 'discount_price' => 21000])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_price');

        $this->actingAs($admin)->postJson($url, ['brand' => 'BMW', 'asking_price' => 20000, 'discount_price' => ''])->assertOk();
        $this->assertNull($v->fresh()->discount_price);
    }

    public function test_listing_card_shows_old_price_struck_and_new_price_highlighted(): void
    {
        $this->vehicle(['discount_price' => 18000]);

        $html = $this->get(route('vehicles.list'))->assertOk()->getContent();

        $this->assertStringContainsString('iz-veh-card__price--discount', $html);
        $this->assertMatchesRegularExpression('#iz-veh-card__now">[^<]*18[^<]*000#u', $html);
        $this->assertMatchesRegularExpression('#<del>[^<]*20[^<]*000#u', $html);
    }

    public function test_card_without_discount_shows_a_single_price(): void
    {
        $this->vehicle();

        $html = $this->get(route('vehicles.list'))->assertOk()->getContent();

        $this->assertStringNotContainsString('iz-veh-card__price--discount', $html);
        $this->assertStringNotContainsString('<del>', $html);
    }

    public function test_detail_shows_struck_price_and_json_ld_uses_the_discount(): void
    {
        $v = $this->vehicle(['discount_price' => 18000]);
        $url = route('vehicles.details', ['brand' => Str::slug($v->brand), 'model' => Str::slug($v->model), 'id' => $v->reference]);

        $html = $this->get($url)->assertOk()->getContent();

        $this->assertStringContainsString('iz-vd-price--discount', $html);
        $this->assertMatchesRegularExpression('#<del>[^<]*20[^<]*000#u', $html);
        $this->assertStringNotContainsString('iz-vd-discount', $html);
        $this->assertStringContainsString('"price":"18000"', $html);
    }

    public function test_max_price_filter_counts_the_discount_price(): void
    {
        $this->vehicle(['brand' => 'Audi', 'model' => 'A3', 'asking_price' => 30000, 'discount_price' => 24000]);
        $this->vehicle(['brand' => 'Skoda', 'model' => 'Fabia', 'asking_price' => 30000]);

        $json = $this->getJson('/viaturas-filtradas?price_max=25000')->assertOk()->json();

        $this->assertSame(['Audi'], array_column($json, 'brand'));
        $this->assertSame(24000.0, (float) $json[0]['discount_price']);
    }
}
