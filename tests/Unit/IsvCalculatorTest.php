<?php

namespace Tests\Unit;

use App\Services\Isv\IsvInput;
use App\Services\IsvCalculator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IsvCalculatorTest extends TestCase
{
    private function input(array $o = []): IsvInput
    {
        $o += ['pais' => 'uniao-europeia', 'data' => '2021-06-15', 'comb' => 'gasolina', 'cc' => 1598, 'co2' => 120, 'tipo' => 'passageiros'];

        return new IsvInput($o['pais'], 'usado', Carbon::parse($o['data']), $o['comb'], $o['cc'], $o['co2'], 'NEDC', '0', $o['tipo'], 'inferior');
    }

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10');
    }

    public function test_gasolina_nedc_returns_structured_breakdown(): void
    {
        $r = (new IsvCalculator())->calculate($this->input());
        $expected = json_decode(file_get_contents(base_path('tests/Fixtures/isv/gasolina_ue_2021.json')), true)['isv'];

        $this->assertEquals($expected, $r->isv);
        $this->assertCount(11, $r->breakdown);
        $this->assertSame('5-6 anos', $r->breakdown['age_bracket']);
    }

    public function test_electric_returns_zero_and_null_breakdown(): void
    {
        $r = (new IsvCalculator())->calculate($this->input(['comb' => 'eletrico', 'cc' => null, 'co2' => null]));
        $this->assertSame(0.0, $r->isv);
        $this->assertNull($r->breakdown);
    }

    public function test_future_registration_date_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new IsvCalculator())->calculate($this->input(['data' => '2027-01-01']));
    }

    public function test_isv_never_below_100(): void
    {
        $r = (new IsvCalculator())->calculate($this->input(['data' => '2010-01-01', 'cc' => 1000, 'co2' => 80]));
        $this->assertSame(100.0, $r->isv);
    }
}
