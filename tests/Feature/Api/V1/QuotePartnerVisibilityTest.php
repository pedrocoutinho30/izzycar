<?php

namespace Tests\Feature\Api\V1;

use App\Models\Client;
use Illuminate\Support\Facades\Mail;

/** Um pedido vindo da API tem de aparecer nos registos do parceiro (portal do angariador). */
class QuotePartnerVisibilityTest extends ApiV1TestCase
{
    private function payload(array $o = []): array
    {
        return $o + ['name' => 'Ana Teste', 'phone' => '912345679', 'email' => 'ana@example.com', 'partner_code' => 'PARC01',
            'buyer_type' => 'particular', 'payment_type' => 'pronto_pagamento', 'estimated_purchase_date' => 'imediato', 'data_processing_consent' => true];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_new_customer_appears_in_partner_leads_and_dashboard(): void
    {
        $this->postJson('/api/v1/quotes', $this->payload(), $this->headers())->assertStatus(201);
        $partner = $this->apiClient->partner;

        $this->actingAs($partner)->get(route('admin.angariador.dashboard'))->assertOk()->assertViewHas('pedidosCotacao', 1);
        // O portal do angariador lista os clientes/pedidos pelo owner_id do cliente.
        $lead = Client::where('owner_id', $partner->id)->withCount('formProposals')->first();
        $this->assertSame('ana@example.com', $lead->email);
        $this->assertSame(1, $lead->form_proposals_count);
    }

    public function test_existing_customer_without_owner_is_assigned_to_partner(): void
    {
        Client::forceCreate(['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '912345679', 'is_lead' => true]);
        $this->postJson('/api/v1/quotes', $this->payload(), $this->headers())->assertStatus(201)->assertJsonPath('data.client_created', false);

        $this->actingAs($this->apiClient->partner)->get(route('admin.angariador.dashboard'))->assertViewHas('pedidosCotacao', 1);
    }

    public function test_customer_already_owned_by_another_partner_keeps_original_owner(): void
    {
        $outro = $this->backofficeUser('angariador', ['referral_code' => 'OUTRO1']);
        Client::forceCreate(['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '912345679', 'is_lead' => true, 'owner_id' => $outro->id, 'angariador_code' => 'OUTRO1']);
        $this->postJson('/api/v1/quotes', $this->payload(), $this->headers())->assertStatus(201);

        // Regra do site: o primeiro angariador mantém a lead; o pedido fica na ficha dela.
        $this->actingAs($this->apiClient->partner)->get(route('admin.angariador.dashboard'))->assertViewHas('pedidosCotacao', 0);
        $this->actingAs($outro)->get(route('admin.angariador.dashboard'))->assertViewHas('pedidosCotacao', 1);
    }
}
