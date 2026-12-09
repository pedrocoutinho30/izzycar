<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FormProposal;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class AngariadorPedidosCotacaoTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    public function test_dashboard_shows_only_the_quote_requests_from_the_angariador(): void
    {
        $eu = $this->backofficeUser('angariador');
        $outro = $this->backofficeUser('angariador');

        $meuCliente = Client::forceCreate(['name' => 'Meu Cliente', 'owner_id' => $eu->id]);
        $outroCliente = Client::forceCreate(['name' => 'Outro Cliente', 'owner_id' => $outro->id]);
        foreach ([$meuCliente, $meuCliente, $outroCliente] as $cliente) {
            FormProposal::forceCreate(['client_id' => $cliente->id, 'name' => $cliente->name, 'phone' => '910000000', 'email' => 'cliente@example.test']);
        }

        $this->actingAs($eu)->get(route('admin.angariador.dashboard'))
            ->assertOk()
            ->assertViewHas('pedidosCotacao', 2)
            ->assertSee('Pedidos de cotação');
    }
}
