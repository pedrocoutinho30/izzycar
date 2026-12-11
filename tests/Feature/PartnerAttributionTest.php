<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ConvertedProposal;
use App\Models\User;
use App\Services\ImportQuoteSubmission;
use App\Services\Quote\ImportQuoteContext;
use Illuminate\Support\Facades\Mail;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Atribuição de clientes a parceiros/angariadores durante 12 meses
 * (config angariadores.atribuicao_meses).
 */
class PartnerAttributionTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private function data(): array
    {
        return [
            'name' => 'Ana Teste', 'phone' => '912345679', 'email' => 'ana@example.com',
            'buyer_type' => 'particular', 'payment_type' => 'pronto_pagamento', 'estimated_purchase_date' => 'imediato',
            'data_processing_consent' => true, 'newsletter_consent' => false,
        ];
    }

    private function submit(?User $partner): Client
    {
        Mail::fake();

        return app(ImportQuoteSubmission::class)
            ->submit($this->data(), new ImportQuoteContext($partner, 'Pedido recebido.'))
            ->client->fresh();
    }

    private function partner(string $code): User
    {
        return $this->backofficeUser('angariador', ['referral_code' => $code]);
    }

    public function test_new_client_gets_the_attribution_date(): void
    {
        $a = $this->partner('PARC_A');

        $client = $this->submit($a);

        $this->assertSame($a->id, $client->owner_id);
        $this->assertTrue($client->owner_atribuido_em->isToday());
        $this->assertTrue($client->atribuicaoAtiva());
        $this->assertTrue($client->atribuicaoExpiraEm()->isSameDay(now()->addMonths(12)));
    }

    public function test_another_partner_does_not_take_a_client_within_12_months(): void
    {
        $a = $this->partner('PARC_A');
        $b = $this->partner('PARC_B');
        $this->submit($a);
        $this->travel(11)->months();

        $client = $this->submit($b);

        $this->assertSame($a->id, $client->owner_id);
        $this->assertSame('PARC_A', $client->angariador_code);
    }

    public function test_client_goes_to_the_new_partner_after_the_attribution_expires(): void
    {
        $a = $this->partner('PARC_A');
        $b = $this->partner('PARC_B');
        $this->submit($a);
        $this->travel(13)->months();

        $client = $this->submit($b);

        $this->assertSame($b->id, $client->owner_id);
        $this->assertSame('PARC_B', $client->angariador_code);
        $this->assertTrue($client->owner_atribuido_em->isToday());
    }

    public function test_a_new_reference_from_the_same_partner_renews_the_12_months(): void
    {
        $a = $this->partner('PARC_A');
        $this->submit($a);
        $this->travel(10)->months();

        $client = $this->submit($a);

        $this->assertTrue($client->owner_atribuido_em->isToday());
        $this->travel(10)->months();
        $this->assertTrue($client->fresh()->atribuicaoAtiva());
    }

    public function test_expired_attribution_without_a_new_partner_keeps_the_record_but_is_inactive(): void
    {
        $a = $this->partner('PARC_A');
        $this->submit($a);
        $this->travel(13)->months();

        $client = $this->submit(null);

        $this->assertSame($a->id, $client->owner_id);
        $this->assertFalse($client->atribuicaoAtiva());
    }

    public function test_an_existing_client_without_owner_is_attributed_to_the_partner(): void
    {
        $client = $this->submit(null);
        $this->assertNull($client->owner_id);
        $this->assertFalse($client->atribuicaoAtiva());

        $a = $this->partner('PARC_A');
        $client = $this->submit($a);

        $this->assertSame($a->id, $client->owner_id);
        $this->assertTrue($client->atribuicaoAtiva());
    }

    public function test_manually_assigning_an_owner_stamps_the_date(): void
    {
        $a = $this->partner('PARC_A');
        $client = Client::create(['name' => 'X', 'email' => 'x@example.com', 'phone' => '911111111']);
        $this->assertNull($client->owner_atribuido_em);

        $client->update(['owner_id' => $a->id]);

        $this->assertTrue($client->fresh()->owner_atribuido_em->isToday());

        $client->update(['owner_id' => null]);
        $this->assertNull($client->fresh()->owner_atribuido_em);
    }

    public function test_active_owner_id_is_null_once_the_attribution_expired(): void
    {
        $a = $this->partner('PARC_A');
        $client = $this->submit($a);
        $this->travel(13)->months();

        $this->assertFalse($client->fresh()->atribuicaoAtiva());
        $this->assertNull($client->fresh()->donoAtivoId());
    }

    public function test_partner_keeps_seeing_processes_of_a_client_that_moved_to_another_partner(): void
    {
        $a = $this->partner('PARC_A');
        $b = $this->partner('PARC_B');
        $client = $this->submit($a);
        $proc = ConvertedProposal::unguarded(fn () => ConvertedProposal::create([
            'client_id' => $client->id, 'owner_id' => $a->id, 'status' => 'Iniciada',
        ]));
        $this->travel(13)->months();
        $this->submit($b);

        $this->assertTrue(ConvertedProposal::doAngariador($a->id)->whereKey($proc->id)->exists());
        $this->assertFalse(ConvertedProposal::doAngariador($b->id + 99)->whereKey($proc->id)->exists());
    }
}
