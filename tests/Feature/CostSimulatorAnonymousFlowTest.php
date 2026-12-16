<?php

namespace Tests\Feature;

use App\Mail\CostSimulatorShareMail;
use App\Models\Brand;
use App\Models\Client;
use App\Models\CostSimulator;
use App\Models\LeadActivity;
use App\Models\ModelCar;
use App\Models\Setting;
use App\Services\CostSimulationService;
use App\Services\ImportCostSimulator;
use App\Services\Isv\IsvInput;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Simulador de custos sem identificação obrigatória: resultado, PDF, email, pedido de acompanhamento e legado. */
class CostSimulatorAnonymousFlowTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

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
        ModelCar::create(['name' => 'Série 3', 'brand_id' => $bmw->id]);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'pais_matricula' => 'uniao-europeia', 'estado_viatura' => 'usado', 'brand' => 'BMW', 'model' => 'Série 3',
            'data_matricula' => '2020-05-10', 'combustivel' => 'gasolina', 'cilindrada' => '1998', 'tipo_medicao' => 'WLTP',
            'co2' => '120', 'tipo_veiculo' => 'passageiros', 'valor_carro' => '30000',
            'company_website' => '', '_form_started' => (string) (time() - 30),
        ], $over);
    }

    /** Antispam: honeypot + hora de abertura. */
    private function human(array $over = []): array
    {
        return array_merge(['company_website' => '', '_form_started' => (string) (time() - 30)], $over);
    }

    private function simulate(array $over = []): CostSimulator
    {
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload($over))->assertSessionHasNoErrors();

        return CostSimulator::latest('id')->firstOrFail();
    }

    private function contactData(array $over = []): array
    {
        return $this->human(array_merge([
            'contact_name' => 'Maria Silva', 'contact_email' => 'maria@exemplo.pt', 'contact_phone' => '936215487',
            'situacao' => 'encontrei', 'prazo' => '3_meses', 'observacoes' => 'Um BMW em Munique', 'contact_consent' => '1',
        ], $over));
    }

    // 1 + 2
    public function test_anonymous_simulation_is_saved_and_result_is_visible_without_personal_data(): void
    {
        $sim = $this->simulate();

        $this->assertNull($sim->client_id);
        $this->assertSame('v2', $sim->flow_version);
        $this->assertSame('usado', $sim->estado_viatura);
        $this->assertSame('WLTP', $sim->tipo_medicao);
        $this->assertSame('1998', $sim->cc);
        $this->assertSame('2020-05-10', $sim->year);
        $this->assertSame(CostSimulator::ESTADO_ANONIMA, $sim->identificationState());
        $this->assertSame(0, Client::count());
        $this->assertSame(0, LeadActivity::count());
        Notification::assertNothingSent();
        Mail::assertNothingSent();

        $this->get(route('frontend.cost-simulator.result', $sim->token))->assertOk()
            ->assertSee('BMW Série 3')->assertSee('Discriminação de custos')->assertSee('Quero ajuda com esta importação');
    }

    // 3
    public function test_pdf_downloads_without_email_and_matches_the_simulation(): void
    {
        $sim = $this->simulate();

        $res = $this->get(route('frontend.cost-simulator.pdf', $sim->token));
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertSame(1, $sim->fresh()->pdf_downloads);
        $this->assertSame(0, Client::count());
    }

    public function test_pdf_view_has_the_stored_values_and_no_personal_data(): void
    {
        $client = Client::create(['name' => 'Joana Secreta', 'email' => 'joana@exemplo.pt', 'phone' => '936215487', 'is_lead' => true]);
        $sim = $this->simulate();
        $sim->update(['client_id' => $client->id]);

        $html = view('pdf.cost-simulator', [
            'simulation' => $sim->fresh(),
            'breakdown' => app(CostSimulationService::class)->breakdown($sim->fresh()),
            'vehicleRows' => app(CostSimulationService::class)->vehicleRows($sim->fresh()),
            'vehicle' => 'BMW Série 3', 'isvTable' => $sim->isv_table, 'logo' => null,
        ])->render();

        $this->assertStringContainsString(number_format((float) $sim->total_cost, 2, ',', ' '), $html);
        $this->assertStringContainsString('BMW Série 3', $html);
        $this->assertStringNotContainsString('Joana', $html);
        $this->assertStringNotContainsString('joana@exemplo.pt', $html);
    }

    // 4 + 5
    public function test_share_by_email_sends_the_pdf_and_creates_neither_client_nor_lead(): void
    {
        $sim = $this->simulate();

        $this->post(route('frontend.cost-simulator.email', $sim->token), $this->human(['share_email' => 'Visitante@Exemplo.pt']))
            ->assertRedirect(route('frontend.cost-simulator.result', $sim->token))
            ->assertSessionHas('sim_email_sent', 'visitante@exemplo.pt')
            ->assertSessionHas('sim_email_requested', true);

        Mail::assertSent(CostSimulatorShareMail::class, function ($m) use ($sim) {
            $this->assertTrue($m->hasTo('visitante@exemplo.pt'));
            $this->assertCount(1, $m->attachments());
            $this->assertStringStartsWith('%PDF', $m->pdf);
            $this->assertStringContainsString($sim->token, $m->resultUrl);
            $m->assertSeeInHtml(number_format((float) $sim->total_cost, 2, ',', '.'));

            return true;
        });
        $fresh = $sim->fresh();
        $this->assertSame('visitante@exemplo.pt', $fresh->shared_email);
        $this->assertNotNull($fresh->email_sent_at);
        $this->assertNull($fresh->client_id);
        $this->assertSame(CostSimulator::ESTADO_EMAIL, $fresh->identificationState());
        $this->assertSame(0, Client::count());
    }

    public function test_share_email_is_validated_and_limited(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $sim = $this->simulate();
        $url = route('frontend.cost-simulator.email', $sim->token);

        $this->from(route('frontend.cost-simulator.result', $sim->token))->post($url, $this->human(['share_email' => 'isto-nao-e-email']))->assertSessionHasErrors('share_email');
        $this->from(route('frontend.cost-simulator.result', $sim->token))->post($url, $this->human(['share_email' => '']))->assertSessionHasErrors('share_email');
        Mail::assertNothingSent();

        // Mesmo destinatário: 3 por hora
        for ($i = 0; $i < 3; $i++) {
            $this->post($url, $this->human(['share_email' => 'alvo@exemplo.pt']))->assertSessionHasNoErrors();
        }
        $this->post($url, $this->human(['share_email' => 'alvo@exemplo.pt']))->assertSessionHasErrors('share_email');
        Mail::assertSent(CostSimulatorShareMail::class, 3);
    }

    public function test_share_email_is_limited_per_simulation(): void
    {
        $sim = $this->simulate();
        $sim->update(['email_requests' => 5]);

        $this->post(route('frontend.cost-simulator.email', $sim->token), $this->human(['share_email' => 'novo@exemplo.pt']))->assertSessionHasErrors('share_email');
        Mail::assertNothingSent();
    }

    // 6 + 7
    public function test_follow_up_request_creates_the_lead_linked_to_the_simulation(): void
    {
        $sim = $this->simulate();

        $this->post(route('frontend.cost-simulator.contact', $sim->token), $this->contactData())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sim_contact_sent', true)
            ->assertSessionHas('sim_lead_created', true);

        $client = Client::where('email', 'maria@exemplo.pt')->firstOrFail();
        $this->assertTrue($client->is_lead);
        $this->assertSame('simulador', $client->lead_source);
        $this->assertTrue((bool) $client->data_processing_consent);
        $this->assertFalse((bool) $client->newsletter_consent, 'o contacto comercial não é consentimento de marketing');

        $fresh = $sim->fresh();
        $this->assertSame($client->id, $fresh->client_id);
        $this->assertNotNull($fresh->lead_requested_at);
        $this->assertSame('encontrei', $fresh->lead_situacao);
        $this->assertSame('3_meses', $fresh->lead_prazo);
        $this->assertSame(CostSimulator::ESTADO_LEAD, $fresh->identificationState());
        $this->assertSame($sim->id, $client->costSimulators()->first()->id, 'a simulação vê-se a partir da lead');
        $this->assertSame(1, LeadActivity::where('client_id', $client->id)->where('title', 'like', 'Pediu acompanhamento%')->count());
    }

    public function test_marketing_consent_is_stored_only_when_ticked(): void
    {
        $sim = $this->simulate();
        $this->post(route('frontend.cost-simulator.contact', $sim->token), $this->contactData(['newsletter_consent' => '1']))->assertSessionHasNoErrors();

        $this->assertTrue((bool) Client::where('email', 'maria@exemplo.pt')->value('newsletter_consent'));
    }

    public function test_follow_up_requires_contact_consent_and_valid_data(): void
    {
        $sim = $this->simulate();
        $url = route('frontend.cost-simulator.contact', $sim->token);

        $this->from(route('frontend.cost-simulator.result', $sim->token))
            ->post($url, $this->contactData(['contact_consent' => '', 'contact_phone' => '123', 'situacao' => 'x', 'prazo' => '']))
            ->assertSessionHasErrors(['contact_consent', 'contact_phone', 'situacao', 'prazo']);
        $this->assertSame(0, Client::count());
        $this->assertNull($sim->fresh()->lead_requested_at);
    }

    public function test_repeated_follow_up_does_not_duplicate_the_lead(): void
    {
        $sim = $this->simulate();
        $url = route('frontend.cost-simulator.contact', $sim->token);

        $this->post($url, $this->contactData())->assertSessionHas('sim_lead_created', true);
        $this->post($url, $this->contactData())->assertSessionHas('sim_lead_created', false);
        $this->post($url, $this->contactData(['contact_email' => 'outro@exemplo.pt', 'contact_phone' => '926215487']))->assertSessionHas('sim_lead_created', false);

        $this->assertSame(1, Client::count());
        $this->assertSame(1, LeadActivity::where('title', 'like', 'Pediu acompanhamento%')->count());
        $this->assertSame('maria@exemplo.pt', Client::first()->email);
    }

    public function test_follow_up_reuses_an_existing_client_with_the_same_email(): void
    {
        $existente = Client::create(['name' => 'Maria Silva', 'email' => 'maria@exemplo.pt', 'phone' => '911222333', 'is_lead' => true, 'lead_source' => 'contacto']);
        $sim = $this->simulate();

        $this->post(route('frontend.cost-simulator.contact', $sim->token), $this->contactData())->assertSessionHasNoErrors();

        $this->assertSame(1, Client::count());
        $this->assertSame($existente->id, $sim->fresh()->client_id);
        $this->assertSame('contacto', $existente->fresh()->lead_source, 'não reescreve dados de quem já existia');
    }

    public function test_contact_click_is_counted_without_creating_anything(): void
    {
        $sim = $this->simulate();

        $this->post(route('frontend.cost-simulator.contact-click', $sim->token))->assertNoContent();
        $this->assertSame(1, $sim->fresh()->contact_clicks);
        $this->assertSame(0, Client::count());
    }

    // 8
    public function test_several_anonymous_simulations_stay_independent(): void
    {
        $a = $this->simulate(['valor_carro' => '20000']);
        $b = $this->simulate(['valor_carro' => '35000']);
        $c = $this->simulate(['valor_carro' => '35000', 'brand' => 'BMW', 'combustivel' => 'eletrico']);

        $this->assertSame(3, CostSimulator::count());
        $this->assertCount(3, array_unique([$a->token, $b->token, $c->token]));
        $this->assertNull(CostSimulator::whereNotNull('client_id')->first());
        $this->assertEquals(20000, $a->fresh()->car_value);
        $this->assertEquals(35000, $b->fresh()->car_value);

        $this->post(route('frontend.cost-simulator.contact', $b->token), $this->contactData())->assertSessionHasNoErrors();
        $this->assertNull($a->fresh()->client_id);
        $this->assertNull($c->fresh()->client_id);
        $this->assertNotNull($b->fresh()->client_id);
    }

    public function test_double_submit_of_the_same_form_reuses_the_simulation(): void
    {
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload());
        $first = CostSimulator::first();
        $this->post(route('frontend.cost-simulator.calculate'), $this->payload())->assertRedirect(route('frontend.cost-simulator.result', $first->token));

        $this->assertSame(1, CostSimulator::count());
    }

    // 9
    public function test_unknown_or_malformed_tokens_never_expose_other_simulations(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $sim = $this->simulate();

        foreach (['nao-existe', substr($sim->token, 0, 30), strrev($sim->token), (string) $sim->id, str_repeat('a', 48)] as $token) {
            $this->get(route('frontend.cost-simulator.result', $token))->assertNotFound();
            $this->get(route('frontend.cost-simulator.pdf', $token))->assertNotFound();
            $this->post(route('frontend.cost-simulator.email', $token), $this->human(['share_email' => 'a@exemplo.pt']))->assertNotFound();
            $this->post(route('frontend.cost-simulator.contact', $token), $this->contactData())->assertNotFound();
        }
        $this->assertSame(0, Client::count());
        Mail::assertNothingSent();
    }

    public function test_result_page_never_shows_another_visitors_personal_data(): void
    {
        $client = Client::create(['name' => 'Joana Secreta', 'email' => 'joana@exemplo.pt', 'phone' => '936215487', 'is_lead' => true]);
        $other = $this->simulate();
        $other->update(['client_id' => $client->id, 'lead_requested_at' => now()]);
        $mine = $this->simulate(['valor_carro' => '41000']);

        foreach ([$mine, $other] as $sim) {
            $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();
            $this->assertStringNotContainsString('Joana', $html);
            $this->assertStringNotContainsString('joana@exemplo.pt', $html);
        }
    }

    // 10
    public function test_legacy_simulations_are_untouched_and_still_open(): void
    {
        $client = Client::create(['name' => 'Maria Silva', 'email' => 'maria@exemplo.pt', 'phone' => '936215487', 'is_lead' => true, 'lead_source' => 'simulador']);
        $legacy = CostSimulator::create([
            'client_id' => $client->id, 'brand' => 'Audi', 'model' => 'A3', 'car_value' => 20000, 'isv_cost' => 1000,
            'commission_cost' => 600, 'inspection_commission_cost' => 100, 'transport' => 800, 'ipo_cost' => 50, 'imt_cost' => 60,
            'registration_cost' => 70, 'plates_cost' => 40, 'total_cost' => 23020, 'token' => 'legacy'.str_repeat('x', 41), 'isv_table' => '<table></table>',
        ]);
        $semToken = CostSimulator::create([
            'client_id' => $client->id, 'car_value' => 15000, 'isv_cost' => 0, 'commission_cost' => 500, 'inspection_commission_cost' => 0,
            'transport' => 0, 'ipo_cost' => 0, 'imt_cost' => 0, 'registration_cost' => 0, 'plates_cost' => 0, 'total_cost' => 15800,
        ]);

        $this->simulate();   // o fluxo novo não toca nos registos antigos

        $fresh = $legacy->fresh();
        $this->assertNull($fresh->flow_version, 'os registos antigos ficam como estão: flow_version NULL = legado');
        $this->assertSame($client->id, $fresh->client_id);
        $this->assertNull($fresh->lead_requested_at);
        $this->assertSame(CostSimulator::ESTADO_LEGADO, $fresh->identificationState());
        $this->assertNull($semToken->fresh()->token, 'sem preencher tokens em falta');
        $this->assertNull($semToken->fresh()->flow_version);
        $this->assertSame(2, CostSimulator::whereNull('flow_version')->count());
        $this->assertSame(1, CostSimulator::where('flow_version', 'v2')->count());

        $this->get(route('frontend.cost-simulator.result', $legacy->token))->assertOk()->assertSee('Maria Silva')->assertSee('Audi A3');
        $this->get(route('frontend.cost-simulator.pdf', $legacy->token))->assertOk();

        $b = app(CostSimulationService::class)->breakdown($legacy);
        $this->assertEquals(2020.0, $b['services']);
        $this->assertArrayNotHasKey('lines', $b);
    }

    public function test_migration_keeps_existing_rows_and_adds_nullable_columns(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumns('cost_simulators', ['flow_version', 'estado_viatura', 'tipo_medicao', 'shared_email', 'lead_requested_at', 'lead_observacoes']));
        $client = Client::create(['name' => 'X Y Z', 'email' => 'x@exemplo.pt', 'phone' => '936215487', 'is_lead' => true]);
        $row = CostSimulator::create(['client_id' => $client->id, 'car_value' => 1000, 'isv_cost' => 0, 'commission_cost' => 0, 'inspection_commission_cost' => 0, 'transport' => 0, 'ipo_cost' => 0, 'imt_cost' => 0, 'registration_cost' => 0, 'plates_cost' => 0, 'total_cost' => 1000]);
        $this->assertSame(0, $row->fresh()->pdf_downloads);
        $this->assertNull($row->fresh()->flow_version);
    }

    // 11
    public function test_ga4_events_come_only_from_real_server_actions_and_carry_no_personal_data(): void
    {
        // A simulação anuncia simulation_completed uma só vez (aviso de uso único, consumido na página de resultado).
        $page = html_entity_decode($this->followingRedirects()->post(route('frontend.cost-simulator.calculate'), $this->payload())->getContent());
        $this->assertStringContainsString('simulation_completed', $page);
        $this->assertStringNotContainsString('simulation_lead_created', $page);
        $this->assertStringNotContainsString('simulation_email_requested', $page);

        $sim = CostSimulator::firstOrFail();
        $result = route('frontend.cost-simulator.result', $sim->token);

        // Recarregar ou abrir a ligação do email não repete nada.
        $again = $this->get($result)->getContent();
        $this->assertStringContainsString('data-sim-events="[]"', $again);

        // Pedido de acompanhamento: parâmetros sem email, telefone ou nome.
        $this->post(route('frontend.cost-simulator.contact', $sim->token), $this->contactData());
        $page = $this->get($result)->getContent();
        preg_match('/data-sim-params="([^"]*)"/', $page, $m);
        $params = html_entity_decode($m[1]);
        $this->assertStringNotContainsString('maria', strtolower($params));
        $this->assertStringNotContainsString('936215487', $params);
        $this->assertSame(['combustivel', 'faixa_valor'], array_keys(json_decode($params, true)));
    }

    public function test_lead_created_event_is_announced_once_after_the_request(): void
    {
        $sim = $this->simulate();
        $url = route('frontend.cost-simulator.contact', $sim->token);

        $page = $this->followingRedirects()->post($url, $this->contactData())->getContent();
        $this->assertStringContainsString('simulation_lead_created', html_entity_decode($page));

        $page = $this->followingRedirects()->post($url, $this->contactData())->getContent();
        $this->assertStringNotContainsString('simulation_lead_created', html_entity_decode($page), 'um segundo pedido não é uma nova lead');
    }

    public function test_events_script_is_shipped_and_has_all_event_names(): void
    {
        $js = file_get_contents(public_path('js/izzy-sim-events.js'));
        foreach (['simulation_started', 'simulation_pdf_download', 'simulation_contact_clicked'] as $e) {
            $this->assertStringContainsString($e, $js);
        }
        $result = view('frontend.cost-simulator.result')->getName();
        $this->assertNotEmpty($result);
        $src = file_get_contents(resource_path('views/frontend/cost-simulator/result.blade.php'));
        foreach (['simulation_completed', 'simulation_email_requested', 'simulation_lead_created', 'simulation_pdf_download'] as $e) {
            $this->assertStringContainsString($e, $src);
        }
    }

    // 12
    public function test_calculation_is_identical_to_the_calculator_service(): void
    {
        $sim = $this->simulate(['valor_carro' => '30.000,00']);

        $esperado = app(ImportCostSimulator::class)->simulate(
            new IsvInput('uniao-europeia', 'usado', Carbon::parse('2020-05-10'), 'gasolina', '1998', '120', 'WLTP', '0', 'passageiros', null),
            30000.0
        );
        $this->assertEqualsWithDelta($esperado->totalCost, (float) $sim->total_cost, 0.005);
        $this->assertEqualsWithDelta($esperado->isv->isv, (float) $sim->isv_cost, 0.005);
        $this->assertEquals($esperado->services['commission'], (float) $sim->commission_cost);
        $this->assertEquals($esperado->services['transport'], (float) $sim->transport);
        $this->assertEqualsWithDelta($esperado->servicesTotal, $sim->servicesTotal(), 0.005);
        $this->assertEqualsWithDelta(2020.0, $sim->servicesTotal(), 0.005, 'serviços = 750 + 100 + 800 + 50 + 60 + 70 + 40 + 150');
    }

    public function test_car_value_parsing_matches_the_previous_rules(): void
    {
        foreach (['30000' => 30000, '30.000' => 30000, '30 000' => 30000, '30.000,50' => 30000.5, '30,000' => 30000, '30,5' => 30.5, '1.234.567' => 1234567] as $in => $out) {
            $this->assertEquals($out, CostSimulationService::parseCarValue((string) $in), $in);
        }
    }

    public function test_electric_without_engine_data_still_simulates(): void
    {
        $sim = $this->simulate(['combustivel' => 'eletrico', 'cilindrada' => null, 'co2' => null, 'tipo_medicao' => null, 'tipo_veiculo' => null]);

        $this->assertEquals(0.0, (float) $sim->isv_cost);
        $this->get(route('frontend.cost-simulator.result', $sim->token))->assertOk()->assertDontSee('Detalhe do Cálculo ISV');
    }

    public function test_result_and_pdf_do_not_show_the_services_detail(): void
    {
        $sim = $this->simulate();
        $html = $this->get(route('frontend.cost-simulator.result', $sim->token))->getContent();
        $pdf = view('pdf.cost-simulator', [
            'simulation' => $sim, 'breakdown' => app(CostSimulationService::class)->breakdown($sim),
            'vehicleRows' => [], 'vehicle' => '', 'isvTable' => null, 'logo' => null,
        ])->render();

        foreach (['Honorários de importação', 'Inspeção à viatura', 'Inspeção periódica', 'Matrículas', 'Gestão do processo'] as $linha) {
            $this->assertStringNotContainsString($linha, $html);
            $this->assertStringNotContainsString($linha, $pdf);
        }
        $this->assertStringContainsString('Serviços e encargos', $html);
        $this->assertStringContainsString('Serviços Izzycar e encargos', $pdf);
    }

    // Gestão
    public function test_backoffice_list_distinguishes_the_states(): void
    {
        $anon = $this->simulate(['valor_carro' => '21000']);
        $mail = $this->simulate(['valor_carro' => '22000']);
        $mail->update(['shared_email' => 'a@exemplo.pt', 'email_sent_at' => now()]);
        $lead = $this->simulate(['valor_carro' => '23000']);
        $this->post(route('frontend.cost-simulator.contact', $lead->token), $this->contactData());

        $this->assertSame(CostSimulator::ESTADO_ANONIMA, $anon->fresh()->identificationState());
        $this->assertSame(CostSimulator::ESTADO_EMAIL, $mail->fresh()->identificationState());
        $this->assertSame(CostSimulator::ESTADO_LEAD, $lead->fresh()->identificationState());

        $this->actingAs($this->backofficeUser());
        $html = $this->get(route('admin.v2.cost-simulators.index'))->assertOk()->getContent();
        foreach (['Anónima', 'Com email', 'Com lead'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->get(route('admin.v2.cost-simulators.show', $anon->id))->assertOk()->assertSee('Anónima');
        $this->get(route('admin.v2.cost-simulators.show', $lead->id))->assertOk()->assertSee('Maria Silva');
        $this->get(route('admin.v2.cost-simulators.index', ['search' => 'maria']))->assertOk();
        $this->get(route('admin.v2.cost-simulators.index', ['estado' => 'anonima']))->assertOk();
    }
}
