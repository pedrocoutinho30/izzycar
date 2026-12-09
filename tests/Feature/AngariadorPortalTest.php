<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ConvertedProposal;
use App\Models\Proposal;
use App\Models\StatusProposalHistory;
use Illuminate\Support\Facades\Cache;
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

    public function test_angariador_lists_only_own_processes_without_client_data(): void
    {
        $this->converted($this->meuCliente, $this->proposal($this->meuCliente, 'AA00000001'));
        $outro = $this->converted($this->clienteDoOutro, $this->proposal($this->clienteDoOutro, 'BB00000001'));

        $this->actingAs($this->angariador)->get(route('admin.angariador.convertidas'))
            ->assertOk()
            ->assertSee('Audi A4')
            ->assertSee('Transporte')
            ->assertDontSee('Cliente Meu')
            ->assertDontSee('Cliente Alheio')
            ->assertDontSee('Processo #' . $outro->id);
    }

    public function test_detail_shows_status_and_final_value_but_not_client_nor_cost_breakdown(): void
    {
        $converted = $this->converted($this->meuCliente, $this->proposal($this->meuCliente, 'AA00000001'));
        StatusProposalHistory::create(['converted_proposal_id' => $converted->id, 'old_status' => 'Iniciada', 'new_status' => 'Transporte']);

        $response = $this->actingAs($this->angariador)->get(route('admin.angariador.convertidas.show', $converted->id))
            ->assertOk()
            ->assertSee('Transporte')
            ->assertSee('26.071 €', false)
            ->assertDontSee('Cliente Meu')
            ->assertDontSee('AA00000001')
            ->assertDontSee('/gestao/angariador/leads', false);

        foreach (['777', '4321', '4.321', '1234', '1.234', 'nota interna secreta'] as $interno) {
            $response->assertDontSee($interno);
        }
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
            ->assertDontSee('/gestao/angariador/leads', false)
            ->assertDontSee('/gestao/angariador/cotacoes"', false);
    }

    public function test_lead_and_client_areas_are_forbidden_for_a_pure_angariador(): void
    {
        $lead = Client::create(['name' => 'Lead Dela', 'is_lead' => true, 'lead_status' => 'nova', 'owner_id' => $this->angariador->id]);

        foreach ([
            route('admin.angariador.leads'),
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
