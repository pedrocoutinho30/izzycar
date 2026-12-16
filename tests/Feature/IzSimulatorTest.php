<?php

namespace Tests\Feature;

use App\Mail\CostSimulatorResultMail;
use App\Models\Brand;
use App\Models\Client;
use App\Models\CostSimulator;
use App\Models\ModelCar;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Simulador de custos e página de resultado (layouts.iz). Controller, rotas e validação inalterados. */
class IzSimulatorTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    /** Campos do formulário (nomes iguais aos da view anterior). */
    private const FIELDS = [
        'pais_matricula', 'estado_viatura', 'brand', 'model', 'data_matricula', 'combustivel', 'cilindrada',
        'tipo_medicao', 'co2', 'emissao_particulas', 'tipo_veiculo', 'autonomia', 'valor_carro',
        'name', 'email', 'phone', 'data_processing_consent', 'newsletter_consent',
        'company_website', '_form_started', '_token',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Mail::fake();
        Notification::fake();

        foreach (['phone' => '+351 928 459 346', 'email' => 'geral@exemplo.pt', 'address' => 'Porto', 'facebook' => 'x', 'insta' => 'x', 'vat_number' => 'x', 'logo' => 'x'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }
        foreach (['inspection_commission_cost' => 100, 'custo_transporte' => 800, 'custo_imt' => 60, 'custo_ipo' => 50, 'custo_registo' => 70, 'custo_matriculas' => 40] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }

        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });

        $bmw = Brand::create(['name' => 'BMW']);
        ModelCar::create(['name' => 'i4', 'brand_id' => $bmw->id]);
        ModelCar::create(['name' => 'Série 3', 'brand_id' => $bmw->id]);
        $audi = Brand::create(['name' => 'Audi']);
        ModelCar::create(['name' => 'A3', 'brand_id' => $audi->id]);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'pais_matricula' => 'uniao-europeia', 'estado_viatura' => 'usado', 'brand' => 'BMW', 'model' => 'Série 3',
            'data_matricula' => '2020-05-10', 'combustivel' => 'gasolina', 'cilindrada' => '1998', 'tipo_medicao' => 'WLTP',
            'co2' => '120', 'tipo_veiculo' => 'passageiros', 'valor_carro' => '30000',
            'name' => 'Maria Silva', 'email' => 'maria@exemplo.pt', 'phone' => '936215487',
            'data_processing_consent' => '1', 'newsletter_consent' => '1',
            'company_website' => '', '_form_started' => (string) (time() - 30),
        ], $over);
    }

    /** Resultado guardado como o controller o guarda (valores e token). */
    private function storedResult(array $over = []): CostSimulator
    {
        $client = Client::create(['name' => 'Maria Silva', 'email' => 'maria@exemplo.pt', 'phone' => '936215487', 'origin' => 'Simulador de Custos', 'is_lead' => true, 'lead_source' => 'simulador']);

        return CostSimulator::create(array_merge([
            'client_id' => $client->id, 'brand' => 'BMW', 'model' => 'Série 3', 'car_value' => 30000, 'isv_cost' => 1234.56,
            'commission_cost' => 1000, 'inspection_commission_cost' => 100, 'transport' => 800, 'ipo_cost' => 50,
            'imt_cost' => 60, 'registration_cost' => 70, 'plates_cost' => 40, 'total_cost' => 33654.56,
            'isv_table' => "<table class='table table-bordered'><tr><th colspan='3'>Tabela ISV aplicável: A</th></tr><tr><td>01. Componente cilindrada</td><td>1998 cc</td><td>1.234,56 €</td></tr><tr><th colspan='2'>06. Total ISV</th><th>1.234,56 €</th></tr></table><script>alert(1)</script>",
            'token' => 'tok-'.str_repeat('a', 44),
        ], $over));
    }

    public function test_site_stores_the_same_fee_the_calculator_returns(): void
    {
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload(['valor_carro' => '30000']))->assertRedirect();
        $this->assertEquals(750, CostSimulator::first()->commission_cost);
        $this->assertEquals(app(\App\Services\ImportFeeCalculator::class)->fee(30000), CostSimulator::first()->commission_cost);

        CostSimulator::query()->delete();
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload(['valor_carro' => '18000']))->assertRedirect();
        $this->assertEquals(615, CostSimulator::first()->commission_cost);
    }

    // ---------- Origem do contacto (UTM) ----------

    public function test_utm_params_are_stored_on_the_simulation(): void
    {
        $tracking = [
            'utm_source' => 'facebook', 'utm_medium' => 'social', 'utm_campaign' => 'simulador_importacao', 'utm_content' => 'grupo_bmw', 'utm_term' => '',
            'gclid' => '', 'fbclid' => 'IwAR123',
            'first_utm_source' => 'google', 'first_utm_medium' => 'cpc', 'first_utm_campaign' => 'marca', 'first_utm_content' => '', 'first_utm_term' => 'importar bmw',
            'landing_page' => '/simulador-custos', 'referrer' => 'https://l.facebook.com/l.php?u=abc', 'first_at' => now()->subDays(3)->toIso8601String(),
        ];
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload(['tracking' => $tracking]))->assertRedirect();

        $sim = CostSimulator::first();
        $this->assertSame(Client::where('email', 'maria@exemplo.pt')->value('id'), $sim->client_id);
        $this->assertSame('facebook', $sim->utm_source);
        $this->assertSame('social', $sim->utm_medium);
        $this->assertSame('simulador_importacao', $sim->utm_campaign);
        $this->assertSame('grupo_bmw', $sim->utm_content);
        $this->assertNull($sim->utm_term);
        $this->assertSame('IwAR123', $sim->fbclid);
        $this->assertSame('google', $sim->first_utm_source);
        $this->assertSame('importar bmw', $sim->first_utm_term);
        $this->assertSame('/simulador-custos', $sim->landing_page);
        $this->assertSame('l.facebook.com/l.php', $sim->referrer, 'o referrer guarda-se sem query string');
        $this->assertNotNull($sim->first_touch_at);
    }

    public function test_direct_visit_leaves_attribution_empty(): void
    {
        $empty = array_fill_keys(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid', 'landing_page', 'referrer', 'first_at'], '');

        foreach ([[], ['tracking' => $empty]] as $extra) {
            CostSimulator::query()->delete();
            $this->post(route('frontend.cost-simulator.calculate'), $this->payload($extra))->assertRedirect();
            $sim = CostSimulator::first();
            foreach (['utm_source', 'utm_campaign', 'gclid', 'first_utm_source', 'landing_page', 'referrer', 'first_touch_at'] as $campo) {
                $this->assertNull($sim->{$campo}, $campo);
            }
            $this->assertFalse($sim->hasAttribution());
        }
    }

    public function test_attribution_is_sanitized_and_never_blocks_the_lead(): void
    {
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload(['tracking' => [
            'utm_source' => str_repeat('a', 400),
            'utm_campaign' => 'maria@exemplo.pt',
            'utm_medium' => '<script>alert(1)</script>',
            'utm_content' => ['array'],
            'landing_page' => 'javascript:alert(1)',
            'referrer' => 'javascript:alert(1)',
            'first_at' => 'not a date',
        ]]))->assertRedirect()->assertSessionHasNoErrors();

        $sim = CostSimulator::first();
        $this->assertNotNull($sim);
        $this->assertSame(150, strlen($sim->utm_source));
        $this->assertNull($sim->utm_campaign, 'um email num UTM é descartado');
        $this->assertSame('scriptalert1script', $sim->utm_medium);
        $this->assertNull($sim->utm_content);
        $this->assertNull($sim->landing_page);
        $this->assertNull($sim->referrer);
        $this->assertNull($sim->first_touch_at);
    }

    public function test_form_ships_hidden_tracking_fields(): void
    {
        $html = $this->get(route('frontend.cost-simulator'))->assertOk()->getContent();
        $this->assertStringContainsString('name="tracking[utm_source]"', $html);
        $this->assertStringContainsString('name="tracking[first_utm_campaign]"', $html);
        $this->assertStringContainsString('name="tracking[landing_page]"', $html);
        $this->assertStringContainsString('js/izzy-utm.js', $html);
        $this->assertMatchesRegularExpression('/<form[^>]*data-utm-form/', $html);
    }

    // ---------- Caracterização (passa com a view anterior e com a nova) ----------

    public function test_get_renders_the_form_with_the_same_field_names(): void
    {
        $html = $this->get(route('frontend.cost-simulator'))->assertOk()->getContent();

        foreach (self::FIELDS as $name) {
            $this->assertMatchesRegularExpression('/name="'.preg_quote($name, '/').'"/', $html, "Falta o campo $name");
        }
        $this->assertMatchesRegularExpression('#<form[^>]+method="POST"[^>]+action="'.preg_quote(route('frontend.cost-simulator.calculate'), '#').'"|<form[^>]+action="'.preg_quote(route('frontend.cost-simulator.calculate'), '#').'"[^>]+method="post"#i', $html);
    }

    public function test_every_key_the_controllers_read_has_a_field(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/Frontend/CostSimulatorController.php'))
             .file_get_contents(app_path('Http/Controllers/Frontend/ImportSimulatorController.php'));
        preg_match_all('/\$request->input\(\'(\w+)\'/', $src, $a);
        preg_match_all('/\$request->(\w+)\b(?!\()/', file_get_contents(app_path('Http/Controllers/Frontend/ImportSimulatorController.php')), $b);
        // propriedades dinâmicas do pedido lidas pelo cálculo do ISV (as restantes são métodos do Request)
        $props = array_values(array_intersect(array_unique($b[1]), ['pais_matricula', 'estado_viatura', 'co2', 'cilindrada', 'combustivel', 'tipo_veiculo', 'tipo_medicao', 'data_matricula', 'autonomia', 'emissao_particulas']));
        $read = array_unique(array_merge($a[1], $props));

        $this->assertNotEmpty($read);
        $html = $this->get(route('frontend.cost-simulator'))->getContent();
        foreach ($read as $key) {
            $this->assertStringContainsString('name="'.$key.'"', $html, "O controller lê $key mas não há campo");
        }
    }

    public function test_validated_keys_list_matches_the_controller(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/Frontend/CostSimulatorController.php'));
        $start = strpos($src, '$request->validate([');
        $end = strpos($src, '], [', $start);
        preg_match_all("/^ {12}'(\w+)' =>/m", substr($src, $start, $end - $start), $m);

        $this->assertSame(['name', 'email', 'phone', 'data_processing_consent'], $m[1]);
    }

    public function test_valid_post_stores_the_result_sends_the_email_and_redirects_back_to_the_form(): void
    {
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload())
            ->assertRedirect(route('frontend.cost-simulator'))
            ->assertSessionHas('pending_email', 'maria@exemplo.pt');

        $sim = CostSimulator::first();
        $this->assertNotNull($sim);
        $this->assertSame(48, strlen($sim->token));
        $this->assertEquals(30000, $sim->car_value);
        $this->assertSame('BMW', $sim->brand);
        Mail::assertSent(CostSimulatorResultMail::class, fn ($m) => $m->hasTo('maria@exemplo.pt') && str_contains($m->resultUrl, $sim->token));
    }

    public function test_email_sent_notice_shows_after_a_valid_post(): void
    {
        $this->followingRedirects()->post(route('frontend.cost-simulator.calculate'), $this->payload())
            ->assertOk()->assertSee('maria@exemplo.pt');
    }

    public function test_invalid_post_returns_errors_and_old_input_and_stores_nothing(): void
    {
        $this->from(route('frontend.cost-simulator'))
            ->post(route('frontend.cost-simulator.calculate'), $this->payload(['name' => '', 'phone' => '123']))
            ->assertRedirect(route('frontend.cost-simulator'))
            ->assertSessionHasErrors(['name', 'phone'])
            ->assertSessionHasInput('email', 'maria@exemplo.pt');
        $this->assertSame(0, CostSimulator::count());
    }

    public function test_value_out_of_range_is_rejected_with_the_controller_message(): void
    {
        $this->from(route('frontend.cost-simulator'))
            ->post(route('frontend.cost-simulator.calculate'), $this->payload(['valor_carro' => '100']))
            ->assertSessionHasErrors(['valor_carro' => 'O valor do carro deve estar entre 500€ e 999.999€.']);
        $this->assertSame(0, CostSimulator::count());
    }

    public function test_honeypot_or_missing_start_time_stores_nothing(): void
    {
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload(['company_website' => 'http://spam']));
        $this->post(route('frontend.cost-simulator.calculate'), array_diff_key($this->payload(), ['_form_started' => 1]));
        $this->assertSame(0, CostSimulator::count());
    }

    public function test_sixth_request_with_the_same_email_gets_the_limite_error(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('frontend.cost-simulator.calculate'), $this->payload())->assertSessionMissing('errors');
        }
        $this->from(route('frontend.cost-simulator'))
            ->post(route('frontend.cost-simulator.calculate'), $this->payload())
            ->assertRedirect(route('frontend.cost-simulator'))
            ->assertSessionHasErrors('limite');
        $this->assertSame(5, CostSimulator::count());
    }

    public function test_result_for_a_stored_token_renders_and_unknown_token_is_404(): void
    {
        $sim = $this->storedResult();

        $this->get(route('frontend.cost-simulator.result', $sim->token))->assertOk()->assertSee('Maria Silva');
        $this->get(route('frontend.cost-simulator.result', 'nao-existe'))->assertNotFound();
    }

    public function test_result_cta_goes_to_the_import_form_and_new_simulation(): void
    {
        $sim = $this->storedResult();
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();

        $this->assertStringContainsString('href="'.route('frontend.form-import').'"', $html);
        $this->assertStringContainsString('href="'.route('frontend.cost-simulator').'"', $html);
    }

    public function test_result_never_prints_scripts_from_the_stored_isv_table(): void
    {
        $sim = $this->storedResult();
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();

        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringContainsString('Componente cilindrada', $html);
    }

    public function test_pages_have_a_single_h1(): void
    {
        $sim = $this->storedResult();

        $this->assertSame(1, substr_count($this->get(route('frontend.cost-simulator'))->getContent(), '<h1'));
        $this->assertSame(1, substr_count($this->get(route('frontend.cost-simulator.result', $sim->token))->getContent(), '<h1'));
    }

    // ---------- Novo design (layouts.iz) ----------

    private function postInvalid(array $over = [])
    {
        return $this->followingRedirects()->from(route('frontend.cost-simulator'))
            ->post(route('frontend.cost-simulator.calculate'), $this->payload($over));
    }

    public function test_pages_use_the_new_layout_with_seo_and_route_canonicals(): void
    {
        $sim = $this->storedResult();
        $form = $this->get(route('frontend.cost-simulator'))->getContent();
        $result = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();

        foreach ([$form, $result] as $html) {
            $this->assertStringContainsString('iz-skip-link', $html);
            $this->assertStringContainsString('css/izzy.css', $html);
        }
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.cost-simulator').'">', $form);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.cost-simulator.result', $sim->token).'">', $result);
        $this->assertStringContainsString('"@type":"WebApplication"', $form);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $form);
        $this->assertStringContainsString(route('frontend.cost-simulator'), $form);
        $this->assertStringNotContainsString('sc-hero', $form);
        $this->assertStringNotContainsString('sr-hero', $result);
    }

    public function test_neither_page_emits_a_robots_meta_like_the_previous_pages(): void
    {
        $sim = $this->storedResult();

        foreach ([route('frontend.cost-simulator'), route('frontend.cost-simulator.result', $sim->token)] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertStringNotContainsString('noindex', $html);
            $this->assertStringNotContainsString('name="robots"', $html);
        }
    }

    public function test_server_errors_are_shown_next_to_each_field_with_aria_describedby(): void
    {
        $html = $this->postInvalid(['name' => '', 'email' => 'nao-e-email', 'phone' => '123', 'data_processing_consent' => ''])->getContent();

        foreach (['name', 'email', 'phone', 'data_processing_consent'] as $f) {
            $this->assertMatchesRegularExpression('/<(input|select)[^>]+id="'.$f.'"[^>]*aria-invalid="true"[^>]*aria-describedby="[^"]*'.$f.'-error|<(input|select)[^>]+id="'.$f.'"[^>]*aria-describedby="[^"]*'.$f.'-error[^>]*aria-invalid="true"/', $html, "Sem aria no campo $f");
            $this->assertStringContainsString('id="'.$f.'-error"', $html);
        }
        $this->assertStringContainsString('O nome é obrigatório.', $html);
        $this->assertStringContainsString('Por favor, insira um número de telemóvel português válido.', $html);
    }

    public function test_value_error_is_shown_on_the_value_field(): void
    {
        $html = $this->postInvalid(['valor_carro' => '100'])->getContent();

        $this->assertStringContainsString('id="valor_carro-error"', $html);
        $this->assertStringContainsString('O valor do carro deve estar entre 500€ e 999.999€.', $html);
        $this->assertMatchesRegularExpression('/id="valor_carro"[^>]*aria-describedby="[^"]*valor_carro-error/', $html);
    }

    public function test_old_input_is_kept_including_the_model_and_selects(): void
    {
        $html = $this->postInvalid(['name' => '', 'brand' => 'BMW', 'model' => 'Série 3', 'combustivel' => 'diesel', 'co2' => '99', 'valor_carro' => '25000'])->getContent();

        $this->assertStringContainsString('value="maria@exemplo.pt"', $html);
        $this->assertStringContainsString('value="99"', $html);
        $this->assertStringContainsString('value="25000"', $html);
        $this->assertMatchesRegularExpression('/<option value="Série 3"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="diesel"\s+selected/', $html);
    }

    public function test_unticked_newsletter_stays_unticked_after_an_error(): void
    {
        $html = $this->postInvalid(['name' => '', 'newsletter_consent' => null])->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]+name="newsletter_consent"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]+name="newsletter_consent"[^>]*\schecked/', $html);
    }

    public function test_limite_error_is_shown_as_an_alert_for_people_without_js(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('frontend.cost-simulator.calculate'), $this->payload());
        }
        $html = $this->postInvalid()->getContent();

        $this->assertMatchesRegularExpression('/role="alert"[^>]*>\s*Enviou muitos pedidos seguidos/', $html);
    }

    public function test_without_js_every_conditional_block_is_visible_and_nothing_is_hidden(): void
    {
        $html = $this->get(route('frontend.cost-simulator'))->getContent();
        $main = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));

        foreach (['cilindrada', 'tipo_medicao', 'co2', 'emissao_particulas', 'tipo_veiculo', 'autonomia'] as $f) {
            $this->assertStringContainsString('name="'.$f.'"', $main);
        }
        $this->assertStringNotContainsString('display:none', $main);
        $this->assertDoesNotMatchRegularExpression('/<[^>]+\shidden[\s>][^>]*>/', preg_replace('/<p class="iz-import-form__alert"[^>]*hidden[^>]*>/', '', $main));
        $this->assertStringContainsString('required', $main);
    }

    public function test_form_loads_its_own_deferred_script_without_inline_scripts(): void
    {
        $html = $this->get(route('frontend.cost-simulator'))->getContent();

        $this->assertMatchesRegularExpression('#<script src="[^"]*js/izzy-simulator\.js\?v=\d*" defer></script>#', $html);
        $this->assertFileExists(public_path('js/izzy-simulator.js'));
        $this->assertStringNotContainsString('bootstrap.Tooltip', $html);
        $this->assertStringNotContainsString('data-bs-toggle', $html);
    }

    public function test_labels_privacy_link_and_newsletter_default(): void
    {
        $html = $this->get(route('frontend.cost-simulator'))->getContent();

        foreach (['pais_matricula', 'estado_viatura', 'brand', 'model', 'data_matricula', 'combustivel', 'cilindrada', 'tipo_medicao', 'co2', 'emissao_particulas', 'tipo_veiculo', 'autonomia', 'valor_carro', 'name', 'email', 'phone', 'data_processing_consent', 'newsletter_consent'] as $id) {
            $this->assertStringContainsString('for="'.$id.'"', $html, "Sem label para $id");
        }
        $this->assertStringContainsString('href="'.route('frontend.privacy').'"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]+name="newsletter_consent"[^>]+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]+name="data_processing_consent"[^>]+checked/', $html);
    }

    public function test_result_values_use_pt_format_with_two_decimals_and_no_nan(): void
    {
        $sim = $this->storedResult();
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();
        $nbsp = "\u{00A0}";

        foreach (['33'.$nbsp.'654,56', '30'.$nbsp.'000,00', '1'.$nbsp.'234,56', '2'.$nbsp.'420,00'] as $v) {
            $this->assertStringContainsString($v.$nbsp.'€', str_replace('&nbsp;', $nbsp, $html), "Falta $v €");
        }
        $this->assertStringNotContainsString('NaN', $html);
        // fora da tabela do ISV (texto guardado pelo controller, onde as células ficam coladas ao strip_tags)
        $this->assertDoesNotMatchRegularExpression('/€\s*(&nbsp;)?\s*\d/', strip_tags(preg_replace('#<table.*</table>#s', '', $html)));
        $this->assertDoesNotMatchRegularExpression('/\d{1,3}\.\d{3},\d{2}\s*€\s*<\/(div|dd|p|strong)/', preg_replace('#<table.*</table>#s', '', $html));
        $this->assertStringNotContainsString('data-count', $html);
    }

    public function test_result_keeps_the_texts_and_every_cost_line(): void
    {
        $sim = $this->storedResult();
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();

        foreach (['Olá, Maria Silva!', 'Aqui está a estimativa de custos para importar o seu veículo para Portugal.', 'Total Chave na Mão (estimativa)',
            'Decomposição de Custos', 'Valor do Carro', 'Preço de aquisição no país de origem', 'Imposto sobre veículos — calculado automaticamente',
            'Serviços Izzycar', 'Transporte · IPO · IMT · Matrícula · Gestão do processo', 'Total Chave na Mão',
            'Valores estimados. Para uma cotação vinculativa e personalizada, contacte-nos.', 'Nova Simulação', 'Quero Importar',
            'Detalhe do Cálculo ISV'] as $t) {
            $this->assertStringContainsString($t, $html, "Falta: $t");
        }
    }

    public function test_isv_detail_is_hidden_when_isv_is_zero(): void
    {
        $sim = $this->storedResult(['isv_cost' => 0, 'isv_table' => '', 'total_cost' => 32420, 'token' => 'tok-'.str_repeat('b', 44)]);
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();

        $this->assertStringNotContainsString('Detalhe do Cálculo ISV', $html);
        $this->assertStringNotContainsString('NaN', $html);
    }

    public function test_isv_table_is_in_a_scrollable_labelled_region(): void
    {
        $sim = $this->storedResult();
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();

        $this->assertMatchesRegularExpression('/<div class="iz-sim__isv"[^>]*role="region"[^>]*aria-labelledby="[^"]+"[^>]*tabindex="0"/', $html);
    }

    public function test_result_escapes_the_client_name(): void
    {
        $sim = $this->storedResult();
        $sim->client->update(['name' => '<script>x</script>']);
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();

        $this->assertStringNotContainsString('<script>x</script>', $html);
    }

    public function test_lang_file_has_the_static_texts(): void
    {
        $this->assertSame('Simulação concluída', __('simulator.result.eyebrow'));
        $this->assertIsArray(__('simulator.form.fields'));
    }
}
