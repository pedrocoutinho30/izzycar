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
        foreach (['commission_cost' => 1000, 'inspection_commission_cost' => 100, 'custo_transporte' => 800, 'custo_imt' => 60, 'custo_ipo' => 50, 'custo_registo' => 70, 'custo_matriculas' => 40] as $label => $value) {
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
}
