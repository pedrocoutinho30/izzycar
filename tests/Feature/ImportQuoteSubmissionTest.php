<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Services\ImportQuoteSubmission;
use App\Services\Quote\ImportQuoteContext;
use Illuminate\Support\Facades\Mail;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class ImportQuoteSubmissionTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private function data(array $o = []): array
    {
        return $o + [
            'name' => 'Ana Teste', 'phone' => '+351 912 345 679', 'email' => 'ana@example.com',
            'buyer_type' => 'particular', 'payment_type' => 'pronto_pagamento', 'estimated_purchase_date' => 'imediato',
            'submodel' => '2.0 TDI', 'data_processing_consent' => true, 'newsletter_consent' => false,
        ];
    }

    private function partner(): User
    {
        return $this->backofficeUser('angariador', ['referral_code' => 'PARC01']);
    }

    private function ctx(?User $p, ?string $origin = 'API · Site X (Parceiro)'): ImportQuoteContext
    {
        return new ImportQuoteContext($p, 'Pedido recebido via API.', $origin);
    }

    public function test_creates_client_and_proposal_with_partner_attribution(): void
    {
        Mail::fake();
        $p = $this->partner();
        $r = app(ImportQuoteSubmission::class)->submit($this->data(), $this->ctx($p));

        $this->assertTrue($r->clientCreated);
        $this->assertSame($p->id, $r->client->owner_id);
        $this->assertSame('PARC01', $r->client->angariador_code);
        $this->assertSame('importacao', $r->client->lead_source);
        $this->assertSame('API · Site X (Parceiro)', $r->client->origin);
        $this->assertSame('novo', $r->proposal->status);
        $this->assertSame('PARC01', $r->proposal->angariador_code);
        $this->assertSame('API · Site X (Parceiro)', $r->proposal->source);
        $this->assertSame('2.0 TDI', $r->proposal->version);
    }

    public function test_phone_is_normalized_and_duplicate_reuses_client(): void
    {
        Mail::fake();
        $svc = app(ImportQuoteSubmission::class);
        $a = $svc->submit($this->data(), $this->ctx($this->partner()));
        $b = $svc->submit($this->data(['email' => 'outro@example.com', 'phone' => '912345679']), $this->ctx(null));

        $this->assertSame('912345679', $a->proposal->phone);
        $this->assertFalse($b->clientCreated);
        $this->assertSame($a->client->id, $b->client->id);
        $this->assertSame(1, Client::count());
    }

    public function test_mail_failure_does_not_throw(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('smtp down'));
        $r = app(ImportQuoteSubmission::class)->submit($this->data(), $this->ctx(null));
        $this->assertNotNull($r->proposal->id);
    }
}
