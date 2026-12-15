<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Services\ImportFeeCalculator;
use Illuminate\Support\Facades\Cache;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class ImportFeeCalculatorTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function setting(string $label, $value): void
    {
        Setting::updateOrCreate(['label' => $label], ['title' => $label, 'type' => 'number', 'value' => (string) $value]);
    }

    private function fee(float $price): float
    {
        return app(ImportFeeCalculator::class)->fee($price);
    }

    public function test_without_settings_the_config_defaults_apply(): void
    {
        $this->assertSame(['minimum' => 615.0, 'percentage' => 2.5, 'vat' => 23.0], app(ImportFeeCalculator::class)->params());
    }

    public function test_validation_table(): void
    {
        foreach ([10000 => 615, 15000 => 615, 20000 => 615, 24000 => 615, 25000 => 625, 30000 => 750, 35000 => 875, 40000 => 1000, 50000 => 1250] as $price => $expected) {
            $this->assertSame((float) $expected, $this->fee($price), "Preço $price");
        }
    }

    public function test_threshold_is_where_percentage_meets_minimum(): void
    {
        $this->assertSame(615.0, $this->fee(24600));   // 2,5% = 615 exatos
        $this->assertSame(615.0, $this->fee(24599));   // 614,98 < mínimo
        $this->assertSame(615.03, $this->fee(24601.2)); // 615,03 > mínimo
    }

    public function test_only_acquisition_price_is_the_base(): void
    {
        // Transporte 850, ISV 1200, legalização/IPO 400 não entram: a função só recebe o preço.
        $this->assertSame(750.0, $this->fee(30000));
        $this->assertNotSame(round((30000 + 850 + 1200 + 400) * 0.025, 2), $this->fee(30000));
    }

    public function test_vat_is_included_once_not_added(): void
    {
        $calc = app(ImportFeeCalculator::class);

        $this->assertSame(['total' => 615.0, 'base' => 500.0, 'vat' => 115.0], $calc->breakdown(10000));
        $b = $calc->breakdown(30000);
        $this->assertSame(750.0, $b['total']);
        $this->assertSame(round($b['base'] + $b['vat'], 2), $b['total']);
        $this->assertSame(609.76, $b['base']);
    }

    public function test_rounding_to_two_decimals(): void
    {
        $this->assertSame(768.43, $this->fee(30737.33)); // 768,43325
        $this->assertSame(1000.03, $this->fee(40001.1)); // 1000,0275
    }

    public function test_changing_settings_changes_result(): void
    {
        $this->setting('fee_minimum', 650);
        $this->setting('fee_percentage', 2.75);

        $this->assertSame(650.0, $this->fee(20000));   // 550 < 650
        $this->assertSame(825.0, $this->fee(30000));   // 2,75%
        $this->assertSame(['total' => 650.0, 'base' => 528.46, 'vat' => 121.54], app(ImportFeeCalculator::class)->breakdown(20000));

        $this->setting('fee_vat_rate', 6);
        $this->assertSame(613.21, app(ImportFeeCalculator::class)->breakdown(20000)['base']);
    }
}
