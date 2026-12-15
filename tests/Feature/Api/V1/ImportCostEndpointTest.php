<?php

namespace Tests\Feature\Api\V1;

use App\Models\Client;
use App\Models\CostSimulator;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class ImportCostEndpointTest extends ApiV1TestCase
{
    private function payload(array $o = []): array
    {
        return $o + ['pais_matricula' => 'uniao-europeia', 'estado_viatura' => 'usado', 'data_matricula' => '2021-06-15', 'combustivel' => 'gasolina',
            'tipo_veiculo' => 'passageiros', 'cilindrada' => 1598, 'co2' => 120, 'tipo_medicao' => 'NEDC', 'car_value' => 20000];
    }

    private function settings(): void
    {
        foreach (['inspection_commission_cost' => 100, 'custo_transporte' => 500, 'custo_imt' => 50, 'custo_ipo' => 40, 'custo_registo' => 60, 'custo_matriculas' => 20] as $l => $v) {
            Setting::create(['title' => $l, 'label' => $l, 'type' => 'text', 'value' => $v]);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10');
    }

    public function test_total_cost_adds_car_isv_and_services(): void
    {
        $this->settings();
        $d = $this->postJson('/api/v1/import-costs/simulate', $this->payload(), $this->headers())->assertOk()->json('data');

        $this->assertArrayNotHasKey('services', $d);
        $this->assertEquals(1685, $d['services_total']);
        $this->assertEquals(20000 + $d['isv'] + 1685, $d['total_cost']);
    }

    public function test_commission_follows_fee_rule_and_config(): void
    {
        $this->settings();
        // 30.000 € → 2,5% = 750 (em vez de 615): serviços = 750 + 100 + 500 + 50 + 40 + 60 + 20 + 300
        $d = $this->postJson('/api/v1/import-costs/simulate', $this->payload(['car_value' => 30000]), $this->headers())->assertOk()->json('data');
        $this->assertEquals(1820, $d['services_total']);

        foreach (['fee_minimum' => 650, 'fee_percentage' => 2.75] as $l => $v) {
            Setting::create(['title' => $l, 'label' => $l, 'type' => 'number', 'value' => $v]);
        }
        $d = $this->postJson('/api/v1/import-costs/simulate', $this->payload(['car_value' => 30000]), $this->headers())->assertOk()->json('data');
        $this->assertEquals(825 + 1070, $d['services_total']);
    }

    public function test_car_value_bounds_422(): void
    {
        $this->settings();
        foreach ([499, 1000000] as $v) {
            $this->postJson('/api/v1/import-costs/simulate', $this->payload(['car_value' => $v]), $this->headers())
                ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['car_value']]]);
        }
    }

    public function test_does_not_persist_anything(): void
    {
        Mail::fake();
        $this->settings();
        $this->postJson('/api/v1/import-costs/simulate', $this->payload(), $this->headers())->assertOk();

        $this->assertSame(0, Client::count());
        $this->assertSame(0, CostSimulator::count());
        Mail::assertNothingSent();
    }

    public function test_missing_setting_returns_500_without_leaking(): void
    {
        $r = $this->postJson('/api/v1/import-costs/simulate', $this->payload(), $this->headers())->assertStatus(500);
        $this->assertSame('server_error', $r->json('error.code'));
        $this->assertStringNotContainsString('Missing setting', $r->getContent());
    }

    public function test_requires_authentication(): void
    {
        $this->postJson('/api/v1/import-costs/simulate', $this->payload())->assertStatus(401);
    }

    public function test_electric_only_needs_fuel_and_car_value_and_ignores_the_rest(): void
    {
        $this->settings();
        $d = $this->postJson('/api/v1/import-costs/simulate', ['combustivel' => 'eletrico', 'car_value' => 30000], $this->headers())->assertOk()->json('data');

        $this->assertEquals(0, $d['isv']);
        $this->assertNull($d['isv_breakdown']);
        $this->assertEquals(30000 + 1820, $d['total_cost']); // honorários 750 (2,5% de 30.000 €)

        // dados inválidos/futuros são ignorados num elétrico
        $this->postJson('/api/v1/import-costs/simulate', ['combustivel' => 'eletrico', 'car_value' => 30000, 'cilindrada' => 'abc', 'data_matricula' => '2999-01-01', 'tipo_veiculo' => 'xpto'], $this->headers())->assertOk();
    }

    public function test_electric_still_requires_car_value(): void
    {
        $this->postJson('/api/v1/import-costs/simulate', ['combustivel' => 'eletrico'], $this->headers())
            ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['car_value']]]);
    }

    public function test_hybrid_requires_autonomy(): void
    {
        $this->settings();
        $this->postJson('/api/v1/import-costs/simulate', $this->payload(['tipo_veiculo' => 'hibrido']), $this->headers())
            ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['autonomia']]]);
        $this->postJson('/api/v1/import-costs/simulate', $this->payload(['tipo_veiculo' => 'hibrido_plug_in', 'autonomia' => 'igual_superior', 'co2' => 30]), $this->headers())->assertOk();
    }
}
