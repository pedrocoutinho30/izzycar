<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ConvertedProposal;
use App\Models\Proposal;
use App\Models\StatusProposalHistory;
use App\Mail\ProposalSentMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class AngariadorPortalTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private $angariador;

    private $outro;

    private Client $meuCliente;

    private Client $clienteDoOutro;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');

        $this->angariador = $this->backofficeUser('angariador', ['name' => 'Rita']);
        $this->outro = $this->backofficeUser('angariador', ['name' => 'Outro']);
        $this->meuCliente = Client::create(['name' => 'Cliente Meu', 'is_lead' => false, 'lead_status' => 'nova', 'owner_id' => $this->angariador->id]);
        $this->clienteDoOutro = Client::create(['name' => 'Cliente Alheio', 'is_lead' => false, 'lead_status' => 'nova', 'owner_id' => $this->outro->id]);
    }

    private function proposal(Client $client, string $code): Proposal
    {
        return Proposal::create([
            'client_id' => $client->id, 'brand' => 'Audi', 'model' => 'A4', 'proposal_code' => $code, 'status' => 'Aprovada',
            'commission_cost' => 1000, 'transport_cost' => 700, 'ipo_cost' => 50, 'isv_cost' => 4321, 'proposed_car_value' => 20000,
        ]);
    }

    private function converted(Client $client, Proposal $proposal, string $status = 'Transporte'): ConvertedProposal
    {
        return ConvertedProposal::forceCreate([
            'client_id' => $client->id, 'proposal_id' => $proposal->id, 'brand' => 'Audi', 'modelCar' => 'A4', 'status' => $status,
            'custo_transporte' => 777, 'isv' => 4321, 'valor_carro' => 19000, 'valor_primeira_tranche' => 1234, 'observacoes' => 'nota interna secreta',
        ]);
    }

    public function test_total_cost_is_the_same_sum_the_client_sees(): void
    {
        $this->assertSame(26071.0, $this->proposal($this->meuCliente, 'AA00000001')->totalCost());
    }

    public function test_angariador_lists_only_own_processes_with_the_client_name(): void
    {
        $this->converted($this->meuCliente, $this->proposal($this->meuCliente, 'AA00000001'));
        $outro = $this->converted($this->clienteDoOutro, $this->proposal($this->clienteDoOutro, 'BB00000001'));

        $this->actingAs($this->angariador)->get(route('admin.angariador.convertidas'))
            ->assertOk()
            ->assertSee('Audi A4')
            ->assertSee('Transporte')
            ->assertSee('Cliente Meu')
            ->assertDontSee('Cliente Alheio')
            ->assertDontSee('26.071')
            ->assertDontSee('Processo #' . $outro->id);
    }

    public function test_detail_shows_status_and_client_name_but_not_the_quote_value_nor_cost_breakdown(): void
    {
        $converted = $this->converted($this->meuCliente, $this->proposal($this->meuCliente, 'AA00000001'));
        StatusProposalHistory::create(['converted_proposal_id' => $converted->id, 'old_status' => 'Iniciada', 'new_status' => 'Transporte']);

        $response = $this->actingAs($this->angariador)->get(route('admin.angariador.convertidas.show', $converted->id))
            ->assertOk()
            ->assertSee('Transporte')
            ->assertDontSee('26.071')
            ->assertDontSee('Valor final')
            ->assertSee('Cliente Meu')
            ->assertDontSee('AA00000001')
            ->assertDontSee('/gestao/angariador/leads/', false);

        foreach (['777', '4321', '4.321', '1234', '1.234', 'nota interna secreta'] as $interno) {
            $response->assertDontSee($interno);
        }
    }

    public function test_angariador_never_receives_the_quote_link_by_email(): void
    {
        Mail::fake();
        $this->meuCliente->update(['email' => 'cliente@example.com']);
        $this->angariador->update(['email' => 'rita@example.com']);

        $proposal = $this->proposal($this->meuCliente, 'AA00000001');
        $proposal->update(['status' => 'Enviado']);

        Mail::assertSent(ProposalSentMail::class, fn ($mail) => $mail->hasTo('cliente@example.com'));
        Mail::assertNotSent(ProposalSentMail::class, fn ($mail) => $mail->hasTo('rita@example.com'));
    }

    public function test_leads_list_shows_name_and_whether_a_quote_was_sent_but_nothing_else(): void
    {
        $semCotacao = Client::create(['name' => 'Lead Sem Cotacao', 'email' => 'sem@example.com', 'phone' => '911222333', 'is_lead' => true, 'lead_status' => 'nova', 'owner_id' => $this->angariador->id]);
        $rascunho = Client::create(['name' => 'Lead Rascunho', 'is_lead' => true, 'lead_status' => 'nova', 'owner_id' => $this->angariador->id]);
        $enviada = Client::create(['name' => 'Lead Enviada', 'is_lead' => true, 'lead_status' => 'nova', 'owner_id' => $this->angariador->id]);
        $this->proposal($rascunho, 'RA00000001')->update(['status' => 'Pendente']);
        $this->proposal($enviada, 'EN00000001')->update(['status' => 'Enviado']);
        Client::create(['name' => 'Lead Alheia', 'is_lead' => true, 'lead_status' => 'nova', 'owner_id' => $this->outro->id]);

        $html = $this->actingAs($this->angariador)->get(route('admin.angariador.leads'))
            ->assertOk()
            ->assertSee('Lead Sem Cotacao')->assertSee('Lead Rascunho')->assertSee('Lead Enviada')
            ->assertDontSee('Lead Alheia')
            ->assertDontSee('sem@example.com')->assertDontSee('911222333')
            ->assertDontSee('EN00000001')->assertDontSee('/cotacao/', false)
            ->assertDontSee('/gestao/angariador/leads/', false)
            ->assertSee('Cotação enviada')->assertSee('Cotação ainda não enviada')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Cotação enviada</span>'));
        // Lead Sem Cotacao, Lead Rascunho e o 'Cliente Meu' do setUp (sem cotação).
        $this->assertSame(3, substr_count($html, 'Cotação ainda não enviada</span>'));
    }

    public function test_cancelled_process_shows_the_reason_and_removes_the_commission_but_links_to_the_process(): void
    {
        $ativo = $this->converted($this->meuCliente, $this->proposal($this->meuCliente, 'AA00000001'));
        $cancelado = $this->converted($this->meuCliente, $this->proposal($this->meuCliente, 'AA00000002'), 'Cancelada');
        foreach ([$ativo, $cancelado] as $c) {
            $c->forceFill(['owner_id' => $this->angariador->id, 'angariador_commission' => 100])->save();
        }
        $cancelado->forceFill(['motivo_cancelamento' => 'Cliente desistiu da compra'])->save();

        $this->actingAs($this->angariador)->get(route('admin.angariador.comissoes'))
            ->assertOk()
            ->assertSee(route('admin.angariador.convertidas.show', $ativo->id), false)
            ->assertSee(route('admin.angariador.convertidas.show', $cancelado->id), false)
            ->assertSee('Transporte')
            ->assertSee('Cancelada')
            ->assertSee('Motivo: Cliente desistiu da compra')
            ->assertSee('Sem comissão')
            ->assertViewHas('comissaoPendente', 100.0);

        $this->actingAs($this->angariador)->get(route('admin.angariador.convertidas.show', $cancelado->id))
            ->assertOk()->assertSee('Este processo foi cancelado')->assertSee('Cliente desistiu da compra');
        $this->actingAs($this->angariador)->get(route('admin.angariador.convertidas'))
            ->assertOk()->assertSee('Cliente desistiu da compra');
    }

    public function test_angariador_cannot_open_the_process_of_another_angariador(): void
    {
        $converted = $this->converted($this->clienteDoOutro, $this->proposal($this->clienteDoOutro, 'BB00000001'));

        $this->actingAs($this->angariador)->get(route('admin.angariador.convertidas.show', $converted->id))->assertNotFound();
    }

    public function test_commissions_page_does_not_show_the_client_name(): void
    {
        $converted = $this->converted($this->meuCliente, $this->proposal($this->meuCliente, 'AA00000001'));
        $converted->forceFill(['owner_id' => $this->angariador->id])->save();

        $this->actingAs($this->angariador)->get(route('admin.angariador.comissoes'))
            ->assertOk()
            ->assertSee('Processo')
            ->assertSee('#' . $converted->id)
            ->assertDontSee('Cliente Meu');
    }

    public function test_dashboard_and_menu_only_offer_processes_and_commissions(): void
    {
        $this->actingAs($this->angariador)->get(route('admin.angariador.dashboard'))
            ->assertOk()
            ->assertSee('/gestao/angariador/cotacoes-convertidas', false)
            ->assertSee('/gestao/angariador/comissoes', false)
            ->assertSee('/gestao/angariador/leads', false)
            ->assertDontSee('/gestao/angariador/cotacoes"', false);
    }

    public function test_lead_and_client_areas_are_forbidden_for_a_pure_angariador(): void
    {
        $lead = Client::create(['name' => 'Lead Dela', 'is_lead' => true, 'lead_status' => 'nova', 'owner_id' => $this->angariador->id]);

        foreach ([
            route('admin.angariador.leads.kanban'),
            route('admin.angariador.leads.show', $lead->id),
            route('admin.angariador.cotacoes'),
            route('admin.angariador.manual'),
        ] as $url) {
            $this->actingAs($this->angariador)->get($url)->assertForbidden();
        }

        $this->actingAs($this->angariador)->post(route('admin.angariador.leads.store'), ['name' => 'Nova'])->assertForbidden();
        $this->actingAs($this->angariador)->postJson(route('admin.angariador.leads.status', $lead->id), ['status' => 'fria'])->assertForbidden();
        $this->actingAs($this->angariador)->post(route('admin.angariador.leads.activity', $lead->id), ['type' => 'note', 'title' => 'x'])->assertForbidden();
        $this->actingAs($this->angariador)->post(route('admin.angariador.leads.followup', $lead->id), ['next_followup_at' => now()->addDay()->format('Y-m-d H:i')])->assertForbidden();
        $this->actingAs($this->angariador)->get(route('admin.v2.clients.index'))->assertForbidden();
    }
}
