<?php

namespace Tests\Feature;

use App\Models\EvSimulation;
use App\Services\EvSimulatorService;
use Illuminate\Support\Facades\Cache;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class EvSimulatorTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');
    }

    private function answers(array $o = []): array
    {
        return $o + [
            'reason' => 'need', 'fuel' => 'diesel', 'consumption' => 5.5, 'km_band' => '10_20',
            'home' => 'yes', 'work' => 'no', 'home_time' => 'overnight', 'daily_km' => '30_70',
            'long_trips' => 'rarely', 'segment' => 'familiar', 'budget' => 30000,
        ];
    }

    /** Campo de tempo exigido pelo anti-spam. */
    private function human(array $a): array
    {
        return $a + ['_form_started' => time() - 10];
    }

    private function svc(): EvSimulatorService
    {
        return app(EvSimulatorService::class);
    }

    private function make(array $answers = [], array $overrides = []): EvSimulation
    {
        return $this->svc()->create($this->answers($answers), $overrides);
    }

    public function test_energy_calculation_matches_spec_example(): void
    {
        $sim = $this->make(['home' => 'no', 'work' => 'no', 'public' => 'yes']);
        // Com mix 100% casa (override) o exemplo do enunciado: 15.000 km, 5,5 L/100, 1,70 €/L, 17 kWh a 0,20 €/kWh.
        $r = $this->svc()->calculate($sim->answers, $sim->assumptions, [
            'annual_km' => 15000, 'ev_consumption' => 17, 'price_home' => 0.20, 'mix_home' => 100, 'mix_work' => 0, 'mix_public' => 0,
        ]);
        $this->assertEqualsWithDelta(1402.5, $r['costs']['fuel_annual'], 0.001);
        $this->assertEqualsWithDelta(510, $r['costs']['ev_annual'], 0.001);
        $this->assertEqualsWithDelta(892.5, $r['costs']['saving_annual'], 0.001);
        $this->assertEqualsWithDelta(74.375, $r['costs']['saving_monthly'], 0.001);
        $this->assertEqualsWithDelta(4462.5, $r['costs']['saving_5y'], 0.001);
        $this->assertEqualsWithDelta(63.6, $r['costs']['saving_pct'], 0.1);
    }

    public function test_first_car_has_no_combustion_data(): void
    {
        $sim = $this->make(['reason' => 'first', 'fuel' => 'diesel', 'consumption' => 6, 'km_band' => 'gt30']);
        $this->assertNull($sim->answers['fuel']);
        $this->assertNull($sim->answers['km_band']);
        $this->assertNull($sim->results['roi']);
        $this->assertArrayNotHasKey('saving_annual', $sim->results['costs']);
        $this->assertArrayHasKey('ev_100', $sim->results['costs']);
        $this->get(route('frontend.ev-simulator.show', $sim))->assertOk()->assertDontSee('data-ev-roi')->assertDontSee('Calcule o retorno');
    }

    public function test_first_car_ignores_owner_overrides(): void
    {
        $sim = $this->make(['reason' => 'first']);
        $o = $this->svc()->sanitizeOverrides(['annual_km' => 9000, 'fuel_price' => 2, 'price_home' => 0.3], $sim->answers, $sim->assumptions);
        $this->assertSame(['price_home' => 0.3], $o);
    }

    public function test_negative_saving_is_shown_as_is(): void
    {
        $sim = $this->make();
        $r = $this->svc()->calculate($sim->answers, $sim->assumptions, ['price_home' => 5, 'price_work' => 5, 'price_public' => 5]);
        $this->assertLessThan(0, $r['costs']['saving_annual']);
        $this->assertTrue($r['flags']['saving_negative']);
        $this->assertSame('no_return', $this->svc()->calculate($sim->answers, $sim->assumptions, [
            'price_home' => 5, 'alt_price' => 1000, 'ev_price' => 20000, 'maintenance_saving' => 0,
        ])['roi']['status']);
    }

    public function test_roi_scenarios(): void
    {
        $sim = $this->make();
        $roi = fn (array $o) => $this->svc()->calculate($sim->answers, $sim->assumptions, $o)['roi'];

        $this->assertSame('incomplete', $roi([])['status']);
        $ok = $roi(['ev_price' => 30000, 'alt_price' => 24000, 'charger_cost' => 0]);
        $this->assertSame('ok', $ok['status']);
        $this->assertEqualsWithDelta(6000 / $ok['annual_total'], $ok['payback_years'], 0.0001);
        $this->assertSame('no_extra', $roi(['ev_price' => 20000, 'alt_price' => 24000, 'charger_cost' => 0])['status']);
        $this->assertNull($roi(['ev_price' => 20000, 'alt_price' => 24000])['payback_years']);
        $this->assertSame('long', $roi(['ev_price' => 90000, 'alt_price' => 10000, 'charger_cost' => 0])['status']);
        // Caso B: o valor de venda entra como "alternativa".
        $b = $this->make(['reason' => 'considering']);
        $this->assertSame('ok', $this->svc()->calculate($b->answers, $b->assumptions, ['ev_price' => 30000, 'alt_price' => 12000, 'charger_cost' => 0])['roi']['status']);
    }

    public function test_charger_cost_default_only_when_install(): void
    {
        $this->assertEquals(0, $this->make(['home' => 'yes'])->assumptions['charger_cost']);
        $this->assertEquals(800, $this->make(['home' => 'install', 'home_time' => 'overnight'])->assumptions['charger_cost']);
    }

    public function test_compatibility_rules(): void
    {
        $this->assertSame('very_favorable', $this->make()->rating);
        // Sem casa mas com trabalho: viável, não é negativo.
        $this->assertContains($this->make(['home' => 'no', 'work' => 'yes', 'work_time' => 'overnight'])->rating, ['very_favorable', 'favorable']);
        // "Ainda não sei" gera confirmação, não negativo.
        $unknown = $this->make(['home' => 'unknown', 'work' => 'unknown', 'public' => 'unknown']);
        $this->assertSame('conditional', $unknown->rating);
        $this->assertSame('confirm', $unknown->results['compat']['categories']['charging']);
        $this->assertSame('unfavorable', $this->make(['home' => 'no', 'work' => 'no', 'public' => 'no'])->rating);
    }

    public function test_normalize_clears_inapplicable_answers(): void
    {
        $n = $this->svc()->normalizeAnswers($this->answers(['home' => 'no', 'home_time' => 'overnight', 'public' => 'yes', 'work' => 'yes', 'work_time' => 'up_2h']));
        $this->assertNull($n['home_time']);
        $this->assertNull($n['public']);
        $this->assertSame('up_2h', $n['work_time']);
    }

    public function test_mix_must_sum_100_and_respect_availability(): void
    {
        $sim = $this->make(['home' => 'no', 'public' => 'yes']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->svc()->sanitizeOverrides(['mix_home' => 50, 'mix_work' => 0, 'mix_public' => 50], $sim->answers, $sim->assumptions);
    }

    public function test_mix_sum_error(): void
    {
        $sim = $this->make();
        $this->postJson(route('frontend.ev-simulator.recalculate', $sim), ['mix_home' => 50, 'mix_work' => 0, 'mix_public' => 30])->assertStatus(422);
        $ok = $this->postJson(route('frontend.ev-simulator.recalculate', $sim), ['mix_home' => 50, 'mix_work' => 0, 'mix_public' => 50]);
        $ok->assertOk()->assertJsonPath('roi.status', 'incomplete');
    }

    public function test_form_flow_creates_simulation_and_redirects(): void
    {
        $this->get(route('frontend.ev-simulator'))->assertOk()->assertSee('Porque está a pensar comprar um carro elétrico?');
        $resp = $this->post(route('frontend.ev-simulator.store'), $this->human($this->answers()));
        $sim = EvSimulation::firstOrFail();
        $resp->assertRedirect(route('frontend.ev-simulator.show', $sim));
        $this->get(route('frontend.ev-simulator.show', $sim))->assertOk()->assertSee('Pedir cotação de importação')->assertSee('noindex', false);
    }

    public function test_form_validation_by_path(): void
    {
        // Primeiro carro: não exige combustível, consumo nem quilómetros.
        $first = ['reason' => 'first'] + $this->answers();
        unset($first['fuel'], $first['consumption'], $first['km_band']);
        $this->post(route('frontend.ev-simulator.store'), $this->human($first))->assertSessionHasNoErrors();
        // Quem tem carro tem de indicá-los.
        $this->post(route('frontend.ev-simulator.store'), $this->human(['reason' => 'need'] + $first))->assertSessionHasErrors(['fuel', 'consumption', 'km_band']);
        // Casa sem tempo disponível.
        $bad = $this->answers(['home_time' => null]);
        $this->post(route('frontend.ev-simulator.store'), $this->human($bad))->assertSessionHasErrors('home_time');
        // Orçamento acima do slider é aceite.
        $this->post(route('frontend.ev-simulator.store'), $this->human($this->answers(['budget' => 150000])))->assertSessionHasNoErrors();
    }

    public function test_share_keeps_original_and_new_values_create_a_new_simulation(): void
    {
        $sim = $this->make();
        $same = $this->postJson(route('frontend.ev-simulator.share', $sim), ['annual_km' => $sim->assumptions['annual_km']])->assertOk();
        $this->assertSame(route('frontend.ev-simulator.show', $sim), $same->json('url'));
        $this->assertSame(1, $sim->fresh()->shares);

        $new = $this->postJson(route('frontend.ev-simulator.share', $sim), ['annual_km' => 40000])->assertOk();
        $this->assertNotSame($same->json('url'), $new->json('url'));
        $this->assertSame(2, EvSimulation::count());
        $this->assertNull($sim->fresh()->overrides);
    }

    public function test_historic_results_survive_global_price_changes(): void
    {
        $sim = $this->make();
        $before = $sim->results['costs']['ev_annual'];
        $this->svc()->saveSettings(['fuel_prices' => ['diesel' => 3.0], 'electricity' => ['home' => 0.9, 'work' => 0.9, 'public' => 0.9]]);
        $fresh = EvSimulation::find($sim->id);
        $this->assertSame($before, $fresh->results['costs']['ev_annual']);
        $this->assertSame($before, $this->svc()->resultsFor($fresh, [])['costs']['ev_annual']);
        $this->assertGreaterThan($before, $this->make()->results['costs']['ev_annual']);
        $this->get(route('frontend.ev-simulator.show', $fresh))->assertOk();
    }

    public function test_pdf_for_the_three_paths(): void
    {
        foreach ([['reason' => 'need'], ['reason' => 'considering'], ['reason' => 'first']] as $a) {
            $sim = $this->make($a);
            $r = $this->post(route('frontend.ev-simulator.pdf', $sim), ['annual_km' => 12000]);
            $r->assertOk();
            $this->assertSame('application/pdf', $r->headers->get('content-type'));
            $this->assertSame(1, $sim->fresh()->pdf_downloads);
        }
    }

    public function test_cta_counts_click_and_redirects_to_import_form(): void
    {
        $sim = $this->make();
        $this->get(route('frontend.ev-simulator.cta', $sim))->assertRedirect(route('frontend.form-import', ['source' => 'simulador-mobilidade-eletrica']));
        $this->assertSame(1, $sim->fresh()->cta_clicks);
    }

    public function test_result_has_mobile_sticky_cta_and_both_ctas(): void
    {
        $html = $this->get(route('frontend.ev-simulator.show', $this->make()))->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'Pedir cotação de importação'));
        $this->assertStringContainsString('data-ev-sticky', $html);
    }

    public function test_public_ids_are_random_and_unknown_is_404(): void
    {
        $a = $this->make();
        $b = $this->make();
        $this->assertNotSame($a->public_id, $b->public_id);
        $this->assertGreaterThan(20, strlen($a->public_id));
        $this->get(route('frontend.ev-simulator.show', 'nao-existe'))->assertNotFound();
    }

    public function test_sitemap_and_page_seo(): void
    {
        $this->assertContains('frontend.ev-simulator', \App\Support\Sitemap\SitemapBuilder::STATIC_ROUTES);
        $this->get(route('frontend.ev-simulator'))->assertSee('rel="canonical"', false);
    }

    public function test_admin_stats_and_settings(): void
    {
        $this->make();
        $this->make(['reason' => 'first']);
        $admin = $this->backofficeUser('admin');
        $this->actingAs($admin)->get(route('admin.v2.ev-simulator.index'))->assertOk()->assertSee('Simulações concluídas');
        $this->actingAs($admin)->get(route('admin.v2.ev-simulator.index', ['reason' => 'first']))->assertOk();
        $this->actingAs($admin)->get(route('admin.v2.ev-simulator.settings.edit'))->assertOk();

        $s = $this->svc()->settings();
        $s['fuel_prices']['diesel'] = 2.1;
        $this->actingAs($admin)->put(route('admin.v2.ev-simulator.settings.update'), $s)->assertSessionHasNoErrors();
        $this->assertSame(2.1, (float) $this->svc()->settings()['fuel_prices']['diesel']);
        $s['mix']['home']['public'] = 50;
        $this->actingAs($admin)->put(route('admin.v2.ev-simulator.settings.update'), $s)->assertSessionHasErrors('mix');
    }
}
