<?php

namespace Tests\Feature\Api\V1;

use App\Models\Client;
use App\Models\FormProposal;
use Illuminate\Support\Facades\Mail;

class QuoteEndpointTest extends ApiV1TestCase
{
    private function payload(array $o = []): array
    {
        return $o + ['name' => 'Ana Teste', 'phone' => '+351 912 345 679', 'email' => 'ana@example.com', 'partner_code' => 'PARC01',
            'buyer_type' => 'particular', 'payment_type' => 'pronto_pagamento', 'estimated_purchase_date' => 'imediato', 'data_processing_consent' => true];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_requires_authentication(): void
    {
        $this->postJson('/api/v1/quotes', $this->payload())->assertStatus(401);
    }

    public function test_creates_proposal_attributed_to_partner_with_api_origin(): void
    {
        $r = $this->postJson('/api/v1/quotes', $this->payload(['brand' => 'Audi', 'version' => '2.0 TDI']), $this->headers())->assertStatus(201);

        $p = FormProposal::first();
        $this->assertSame('Q' . str_pad((string) $p->id, 6, '0', STR_PAD_LEFT), $r->json('data.reference'));
        $this->assertTrue($r->json('data.client_created'));
        $this->assertSame('PARC01', $p->angariador_code);
        $this->assertSame('API · Site X (Rui Silva)', $p->source);
        $this->assertSame('2.0 TDI', $p->version);
        $c = Client::first();
        $this->assertSame($this->apiClient->partner_id, $c->owner_id);
        $this->assertSame('API · Site X (Rui Silva)', $c->origin);
        $this->assertSame('importacao', $c->lead_source);
    }

    public function test_wrong_or_unknown_partner_code_returns_identical_403(): void
    {
        $this->backofficeUser('angariador', ['referral_code' => 'OUTRO1']);
        $a = $this->postJson('/api/v1/quotes', $this->payload(['partner_code' => 'OUTRO1']), $this->headers())->assertStatus(403);
        $b = $this->postJson('/api/v1/quotes', $this->payload(['partner_code' => 'NAOEXISTE']), $this->headers())->assertStatus(403);

        $this->assertSame($a->getContent(), $b->getContent());
        $this->assertSame('forbidden', $a->json('error.code'));
        $this->assertSame(0, Client::count());
    }

    public function test_revoked_key_returns_401(): void
    {
        $this->apiClient->revoke();
        $this->postJson('/api/v1/quotes', $this->payload(), $this->headers())->assertStatus(401);
    }

    public function test_missing_required_fields_422_lists_all(): void
    {
        $r = $this->postJson('/api/v1/quotes', [], $this->headers())->assertStatus(422);
        foreach (['name', 'phone', 'email', 'partner_code', 'buyer_type', 'payment_type', 'estimated_purchase_date', 'data_processing_consent'] as $f) {
            $this->assertArrayHasKey($f, $r->json('error.details'));
        }
    }

    public function test_consent_false_is_422(): void
    {
        $this->postJson('/api/v1/quotes', $this->payload(['data_processing_consent' => false]), $this->headers())
            ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['data_processing_consent']]]);
    }

    public function test_phone_with_country_code_is_normalized_and_invalid_is_english_422(): void
    {
        $this->postJson('/api/v1/quotes', $this->payload(), $this->headers())->assertStatus(201);
        $this->assertSame('912345679', FormProposal::first()->phone);

        $r = $this->postJson('/api/v1/quotes', $this->payload(['phone' => '123']), $this->headers())->assertStatus(422);
        $this->assertStringContainsString('valid Portuguese mobile number', $r->json('error.details.phone.0'));
    }

    public function test_duplicate_email_reuses_client_but_creates_proposal(): void
    {
        $this->postJson('/api/v1/quotes', $this->payload(), $this->headers())->assertStatus(201);
        $r = $this->postJson('/api/v1/quotes', $this->payload(['phone' => '922222223']), $this->headers())->assertStatus(201);

        $this->assertFalse($r->json('data.client_created'));
        $this->assertSame(1, Client::count());
        $this->assertSame(2, FormProposal::count());
    }

    public function test_retoma_fields_are_ignored(): void
    {
        $this->postJson('/api/v1/quotes', $this->payload(['retoma_option' => 'sim', 'retoma_brand' => 'BMW']), $this->headers())->assertStatus(201);
        $this->assertNull(FormProposal::first()->retoma_option);
        $this->assertNull(FormProposal::first()->retoma_brand);
    }

    public function test_ad_links_required_when_ad_option_sim(): void
    {
        $this->postJson('/api/v1/quotes', $this->payload(['ad_option' => 'sim']), $this->headers())
            ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['ad_links']]]);
    }
}
