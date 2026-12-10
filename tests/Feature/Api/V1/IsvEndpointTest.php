<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Carbon;

class IsvEndpointTest extends ApiV1TestCase
{
    private function payload(array $o = []): array
    {
        return $o + ['pais_matricula' => 'uniao-europeia', 'estado_viatura' => 'usado', 'data_matricula' => '2021-06-15', 'combustivel' => 'gasolina',
            'tipo_veiculo' => 'passageiros', 'cilindrada' => 1598, 'co2' => 120, 'tipo_medicao' => 'NEDC'];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10');
    }

    public function test_requires_authentication(): void
    {
        $this->postJson('/api/v1/isv/calculate', $this->payload())->assertStatus(401);
    }

    public function test_valid_gasolina_request_matches_web_value(): void
    {
        $expected = json_decode(file_get_contents(base_path('tests/Fixtures/isv/gasolina_ue_2021.json')), true)['isv'];
        $r = $this->postJson('/api/v1/isv/calculate', $this->payload(), $this->headers())->assertOk();

        $this->assertEquals($expected, $r->json('data.isv'));
        $this->assertSame('EUR', $r->json('data.currency'));
        $this->assertCount(11, $r->json('data.breakdown'));
    }

    public function test_electric_needs_no_engine_data_and_returns_zero(): void
    {
        $this->postJson('/api/v1/isv/calculate', ['pais_matricula' => 'uniao-europeia', 'estado_viatura' => 'usado', 'data_matricula' => '2023-01-01', 'combustivel' => 'eletrico', 'tipo_veiculo' => 'passageiros'], $this->headers())
            ->assertOk()->assertJsonPath('data.isv', 0)->assertJsonPath('data.breakdown', null);
    }

    public function test_future_or_garbage_registration_date_is_422_not_500(): void
    {
        foreach (['2027-01-01', 'ontem'] as $d) {
            $this->postJson('/api/v1/isv/calculate', $this->payload(['data_matricula' => $d]), $this->headers())
                ->assertStatus(422)->assertJsonPath('error.code', 'validation_failed')->assertJsonStructure(['error' => ['details' => ['data_matricula']]]);
        }
    }

    public function test_missing_required_fields_listed_in_details(): void
    {
        $r = $this->postJson('/api/v1/isv/calculate', [], $this->headers())->assertStatus(422);
        $this->assertArrayHasKey('combustivel', $r->json('error.details'));

        $r = $this->postJson('/api/v1/isv/calculate', ['combustivel' => 'gasolina'], $this->headers())->assertStatus(422);
        foreach (['pais_matricula', 'estado_viatura', 'data_matricula', 'tipo_veiculo', 'cilindrada', 'co2', 'tipo_medicao'] as $f) {
            $this->assertArrayHasKey($f, $r->json('error.details'));
        }
    }

    public function test_diesel_requires_particulates_and_hybrid_requires_autonomy(): void
    {
        $this->postJson('/api/v1/isv/calculate', $this->payload(['combustivel' => 'diesel']), $this->headers())
            ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['emissao_particulas']]]);
        $this->postJson('/api/v1/isv/calculate', $this->payload(['tipo_veiculo' => 'hibrido']), $this->headers())
            ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['autonomia']]]);
    }
}
