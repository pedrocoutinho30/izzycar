<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\ImportFeeCalculator;
use Illuminate\Support\Facades\Cache;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Configurações → Honorários: edição, validação e efeito no cálculo e no formulário de cotações. */
class FeeSettingsTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_page_shows_current_values_and_saves_them(): void
    {
        $this->actingAs($this->backofficeUser('admin'));

        $this->get(route('admin.v2.settings.fees'))->assertOk()->assertSee('value="615"', false)->assertSee('value="2,5"', false);

        $this->put(route('admin.v2.settings.fees.update'), ['minimum_fee' => '650', 'fee_percentage' => '2,75', 'vat_rate' => '23'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.v2.settings.fees'));

        $calc = app(ImportFeeCalculator::class);
        $this->assertSame(['minimum' => 650.0, 'percentage' => 2.75, 'vat' => 23.0], $calc->params());
        $this->assertSame(825.0, $calc->fee(30000));
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs($this->backofficeUser('admin'));

        foreach ([['minimum_fee' => '-1'], ['fee_percentage' => '101'], ['vat_rate' => 'abc'], ['minimum_fee' => '']] as $bad) {
            $this->put(route('admin.v2.settings.fees.update'), $bad + ['minimum_fee' => '615', 'fee_percentage' => '2.5', 'vat_rate' => '23'])
                ->assertSessionHasErrors();
        }
        $this->assertSame(0, Setting::count());
    }

    public function test_new_proposal_form_exposes_the_same_parameters_as_the_backend(): void
    {
        foreach (['fee_minimum' => 650, 'fee_percentage' => 2.75] as $l => $v) {
            Setting::create(['title' => $l, 'label' => $l, 'type' => 'number', 'value' => $v]);
        }
        $this->actingAs($this->backofficeUser('admin'));

        $html = $this->get(route('admin.v2.proposals.create'))->assertOk()->getContent();

        $this->assertStringContainsString('"minimum":650', $html);
        $this->assertStringContainsString('"percentage":2.75', $html);
        $this->assertMatchesRegularExpression('/name="commission_cost"[^>]*value="650"/s', $html);
    }

    public function test_default_costs_use_the_configured_minimum(): void
    {
        $this->assertEquals(615, \App\Services\ProposalService::defaultCosts()['commission_cost']);
        Setting::create(['title' => 'm', 'label' => 'fee_minimum', 'type' => 'number', 'value' => 650]);
        $this->assertEquals(650, \App\Services\ProposalService::defaultCosts()['commission_cost']);
    }

    public function test_obsolete_commission_setting_migration_only_removes_that_row(): void
    {
        Setting::create(['title' => 'c', 'label' => 'commission_cost', 'type' => 'text', 'value' => 1000]);
        Setting::create(['title' => 'p', 'label' => 'phone', 'type' => 'text', 'value' => '1']);

        (require database_path('migrations/2026_12_15_100000_remove_commission_cost_setting.php'))->up();

        $this->assertSame(['phone'], Setting::pluck('label')->all());
    }
}
