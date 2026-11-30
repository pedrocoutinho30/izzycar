<?php

namespace Tests\Feature;

use App\Mail\LegalizationRequestMail;
use App\Models\LegalizationRequest;
use App\Models\Page;
use App\Models\PageType;
use App\Models\Setting;
use App\Support\LegalizationPricing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Secção de preços da página de legalização, configuração no backoffice e modalidade no pedido. */
class LegalizationPricingTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('local');
        Mail::fake();
        foreach (['phone' => '+351 928 459 346', 'email' => 'geral@exemplo.pt', 'address' => 'Porto', 'facebook' => 'x', 'insta' => 'x'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }
        Page::create(['title' => 'Legalização', 'slug' => 'legalizacao-automovel', 'page_type_id' => PageType::create(['name' => 'Serviço'])->id]);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Ana Silva', 'email' => 'ana@exemplo.pt', 'phone' => '912 345 678',
            'brand' => 'BMW', 'model' => 'Série 3', 'first_registration_date' => '2019-05-10',
            'origin_country' => 'Alemanha', 'fuel' => 'diesel', 'in_portugal' => 'nao',
            'has_coc' => 'sim', 'inspection_done' => 'nao', 'isv_regime' => 'nao',
            'data_processing_consent' => '1',
            \App\Http\Middleware\BlockSpamSubmissions::TIME_FIELD => time() - 30,
        ], $over);
    }

    private function settingsPayload(array $over = []): array
    {
        return array_merge(['prices_visible' => '1', 'standard_price' => '270,60', 'complete_price' => '399'], $over);
    }

    public function test_defaults_apply_without_any_setting_row(): void
    {
        $this->assertTrue(LegalizationPricing::visible());
        $this->assertSame(270.6, LegalizationPricing::standard());
        $this->assertSame(399.0, LegalizationPricing::complete());
    }

    public function test_page_shows_both_plans_with_prices_note_and_form_links(): void
    {
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();

        $this->assertStringContainsString('Escolha a solução de legalização ideal para si', $html);
        $this->assertStringContainsString('Legalização Standard', $html);
        $this->assertStringContainsString('Legalização Completa', $html);
        $this->assertMatchesRegularExpression('/270,60\s*€/u', $html);
        $this->assertDoesNotMatchRegularExpression('/220\s*€/u', $html);
        $this->assertStringNotContainsString('+ IVA', $html);
        $this->assertMatchesRegularExpression('/399\s*€/u', $html);
        $this->assertStringContainsString('IVA incluído', $html);
        $this->assertStringContainsString('Recomendado', $html);
        $this->assertStringContainsString('O ISV não está incluído.', $html);
        $this->assertStringContainsString('href="'.route('frontend.legalization-form', ['plano' => 'standard']).'"', $html);
        $this->assertStringContainsString('href="'.route('frontend.legalization-form', ['plano' => 'completa']).'"', $html);
        $this->assertStringContainsString('href="'.route('frontend.cost-simulator').'"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_hidden_prices_remove_the_whole_section_but_keep_the_rest(): void
    {
        $this->actingAs($this->backofficeUser('admin'));
        $this->put(route('admin.v2.settings.legalizations.update'), $this->settingsPayload(['prices_visible' => '0']))->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();
        foreach (['id="precos"', 'iz-pricing', 'Escolha a solução de legalização ideal', 'Legalização Completa', 'Recomendado', 'O ISV não está incluído'] as $x) {
            $this->assertStringNotContainsString($x, $html);
        }
        $this->assertStringContainsString('href="'.route('frontend.legalization-form').'"', $html);
        $this->get(route('frontend.legalization-form'))->assertOk()->assertDontSee('IVA incluído');
    }

    public function test_backoffice_saves_prices_and_site_reflects_them_despite_cache(): void
    {
        $this->actingAs($this->backofficeUser('admin'));
        $this->get(route('admin.v2.settings.legalizations'))->assertOk()->assertSee('270,60')->assertSee('399,00');
        $this->get(route('frontend.legalization'))->assertOk(); // aquece a cache das definições

        $this->put(route('admin.v2.settings.legalizations.update'), $this->settingsPayload([
            'standard_price' => '150,50', 'complete_price' => '450',
        ]))->assertRedirect(route('admin.v2.settings.legalizations'))->assertSessionHasNoErrors();

        $this->assertSame(150.5, LegalizationPricing::standard());
        $this->assertSame(450.0, LegalizationPricing::complete());
        $html = $this->get(route('frontend.legalization'))->getContent();
        $this->assertMatchesRegularExpression('/150,50\s*€/u', $html);
        $this->assertDoesNotMatchRegularExpression('/270,60\s*€/u', explode('id="precos"', $html)[1]);
        $this->assertMatchesRegularExpression('/450\s*€/u', $html);
        $this->assertDoesNotMatchRegularExpression('/399\s*€/u', explode('id="precos"', $html)[1]);
        $this->assertSame(3, Setting::all()->filter(fn ($s) => str_starts_with($s->label, 'legalization_'))->count());
    }

    public function test_backend_rejects_invalid_values(): void
    {
        $this->actingAs($this->backofficeUser('admin'));
        foreach ([
            ['standard_price' => 'abc'], ['standard_price' => '-1'], ['standard_price' => '10,999'],
            ['complete_price' => ''], ['complete_price' => '1000000'],
        ] as $bad) {
            $this->put(route('admin.v2.settings.legalizations.update'), $this->settingsPayload($bad))
                ->assertSessionHasErrors(array_key_first($bad));
        }
        $this->assertSame(0, Setting::all()->filter(fn ($s) => str_starts_with($s->label, 'legalization_'))->count());
    }

    public function test_cta_preselects_the_plan_in_the_form_and_ignores_unknown_values(): void
    {
        $html = $this->get(route('frontend.legalization-form', ['plano' => 'completa']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="completa"\s+selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="standard"\s+selected/', $html);

        $html = $this->get(route('frontend.legalization-form', ['plano' => 'xpto']))->assertOk()->getContent();
        $this->assertStringNotContainsString(' selected', explode('name="service_plan"', $html)[1] ? substr(explode('name="service_plan"', $html)[1], 0, 600) : '');
    }

    public function test_plan_is_stored_emailed_and_shown_in_backoffice(): void
    {
        $this->post('/formulario-legalizacao', $this->payload(['service_plan' => 'completa']))->assertSessionHasNoErrors();
        $pedido = LegalizationRequest::firstOrFail();

        $this->assertSame('completa', $pedido->service_plan);
        Mail::assertSent(LegalizationRequestMail::class, function (LegalizationRequestMail $m) {
            return str_contains($m->envelope()->subject, 'Legalização Completa')
                && str_contains($m->render(), 'Legalização Completa');
        });
        $this->assertDatabaseHas('lead_activities', ['body' => "BMW Série 3 (Alemanha), referência {$pedido->reference}. Modalidade: Legalização Completa."]);

        $this->actingAs($this->backofficeUser('admin'));
        $this->get(route('admin.v2.legalization-requests.index'))->assertOk()->assertSee('Legalização Completa');
        $this->get(route('admin.v2.legalization-requests.show', $pedido))->assertOk()->assertSee('Legalização Completa');
    }

    public function test_plan_is_optional_and_validated(): void
    {
        $this->post('/formulario-legalizacao', $this->payload())->assertSessionHasNoErrors();
        $this->assertNull(LegalizationRequest::firstOrFail()->service_plan);

        $this->post('/formulario-legalizacao', $this->payload(['service_plan' => 'premium']))->assertSessionHasErrors('service_plan');
        $this->assertSame(1, LegalizationRequest::count());
    }

    public function test_seo_fallback_title_and_description_use_the_entry_price(): void
    {
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();

        $this->assertStringContainsString('<title>Legalização de Carro Importado em Portugal | Izzycar</title>', $html);
        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]*desde 270,60\s*€ \(IVA incluído\)/u', $html);
        // "Ver preços" no cabeçalho aponta para a secção
        $this->assertStringContainsString('href="#precos"', $html);
        $this->assertStringContainsString('id="precos"', $html);
    }

    public function test_seo_cms_description_wins_and_hidden_prices_drop_price_from_meta_and_button(): void
    {
        $page = Page::where('slug', 'legalizacao-automovel')->first();
        $page->seo()->create(['title' => 'Título do CMS', 'meta_description' => 'Descrição escrita no CMS.']);
        $html = $this->get(route('frontend.legalization'))->getContent();
        $this->assertStringContainsString('<meta name="description" content="Descrição escrita no CMS.">', $html);
        $this->assertStringContainsString('Título do CMS', $html);

        $page->seo()->update(['meta_description' => null]);
        $this->actingAs($this->backofficeUser('admin'));
        $this->put(route('admin.v2.settings.legalizations.update'), $this->settingsPayload(['prices_visible' => '0']));
        auth()->logout();
        $html = $this->get(route('frontend.legalization'))->getContent();
        $this->assertStringNotContainsString('desde', explode('<meta name="description"', $html)[1] ? substr(explode('<meta name="description"', $html)[1], 0, 250) : '');
        $this->assertStringNotContainsString('href="#precos"', $html);
        $this->assertStringContainsString('href="#regimes-especiais-isv"', $html);
    }
}
