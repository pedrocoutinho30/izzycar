<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Services\ImportCostSimulator;
use App\Services\Isv\IsvInput;
use Illuminate\Support\Carbon;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class ImportCostSimulatorTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private function input(): IsvInput
    {
        return new IsvInput('uniao-europeia', 'usado', Carbon::parse('2021-06-15'), 'gasolina', 1598, 120, 'NEDC', '0', 'passageiros', 'inferior');
    }

    private function settings(): void
    {
        foreach (['commission_cost' => 1000, 'inspection_commission_cost' => 100, 'custo_transporte' => 500, 'custo_imt' => 50, 'custo_ipo' => 40, 'custo_registo' => 60, 'custo_matriculas' => 20] as $l => $v) {
            Setting::create(['title' => $l, 'label' => $l, 'type' => 'text', 'value' => $v]);
        }
    }

    public function test_total_is_car_plus_isv_plus_services(): void
    {
        Carbon::setTestNow('2026-12-10');
        $this->settings();
        $r = app(ImportCostSimulator::class)->simulate($this->input(), 20000.0);

        $this->assertSame(300.0, $r->services['fixed']);
        $this->assertEquals(1000 + 100 + 500 + 50 + 40 + 60 + 20 + 300, $r->servicesTotal);
        $this->assertEquals(20000 + $r->isv->isv + $r->servicesTotal, $r->totalCost);
    }

    public function test_missing_setting_throws_runtime_exception(): void
    {
        Carbon::setTestNow('2026-12-10');
        $this->expectException(\RuntimeException::class);
        app(ImportCostSimulator::class)->simulate($this->input(), 20000.0);
    }
}
