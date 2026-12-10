<?php

namespace Tests\Feature;

use App\Http\Controllers\Frontend\ImportSimulatorController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Fixa o comportamento do cálculo do ISV (resposta do simulador do site).
 * Fixtures geradas com UPDATE_ISV_FIXTURES=1 sobre o código original.
 */
class IsvCalculationCharacterizationTest extends TestCase
{
    public static function cases(): array
    {
        $base = ['pais_matricula' => 'uniao-europeia', 'estado_viatura' => 'usado', 'combustivel' => 'gasolina', 'tipo_veiculo' => 'passageiros', 'tipo_medicao' => 'NEDC', 'autonomia' => 'inferior'];

        return [
            'gasolina_ue_2021' => [array_merge($base, ['cilindrada' => 1598, 'co2' => 120, 'data_matricula' => '2021-06-15'])],
            'gasolina_wltp_2019' => [array_merge($base, ['tipo_medicao' => 'WLTP', 'cilindrada' => 1984, 'co2' => 150, 'data_matricula' => '2019-03-01'])],
            'diesel_particulas_2018' => [array_merge($base, ['combustivel' => 'diesel', 'emissao_particulas' => '+0.0001', 'cilindrada' => 1968, 'co2' => 130, 'data_matricula' => '2018-01-20'])],
            'diesel_outro_pais_2022' => [array_merge($base, ['pais_matricula' => 'outro', 'combustivel' => 'diesel', 'emissao_particulas' => '-0.0001', 'tipo_medicao' => 'WLTP', 'cilindrada' => 1461, 'co2' => 110, 'data_matricula' => '2022-05-10'])],
            'gasolina_menos_1_ano' => [array_merge($base, ['cilindrada' => 999, 'co2' => 95, 'data_matricula' => '2026-10-01'])],
            'plugin_2023' => [array_merge($base, ['tipo_veiculo' => 'hibrido_plug_in', 'autonomia' => 'igual_superior', 'cilindrada' => 1500, 'co2' => 35, 'data_matricula' => '2023-02-01'])],
            'hibrido_2024' => [array_merge($base, ['tipo_veiculo' => 'hibrido', 'autonomia' => 'igual_superior', 'cilindrada' => 1600, 'co2' => 90, 'data_matricula' => '2024-04-04'])],
            'plugin_2018_autonomia_inferior' => [array_merge($base, ['tipo_veiculo' => 'hibrido_plug_in', 'autonomia' => 'inferior', 'cilindrada' => 1400, 'co2' => 30, 'data_matricula' => '2018-07-07'])],
            'eletrico' => [array_merge($base, ['combustivel' => 'eletrico', 'data_matricula' => '2023-01-01'])],
            'minimo_100' => [array_merge($base, ['cilindrada' => 1000, 'co2' => 80, 'data_matricula' => '2010-01-01'])],
        ];
    }

    /** @dataProvider cases */
    public function test_isv_matches_recorded_fixture(array $payload): void
    {
        Carbon::setTestNow('2026-12-10');
        $name = array_search($payload, array_column(self::cases(), 0, null), true);
        $name = array_keys(self::cases())[$name];

        $r = app(ImportSimulatorController::class)->calcular(Request::create('/', 'POST', $payload))->getData(true);
        $actual = ['isv' => (float) $r['isv'], 'html' => $r['html']];
        $file = base_path("tests/Fixtures/isv/{$name}.json");

        if (! file_exists($file) && getenv('UPDATE_ISV_FIXTURES')) {
            file_put_contents($file, json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        $this->assertFileExists($file);
        $this->assertEquals(json_decode(file_get_contents($file), true), $actual);
    }
}
