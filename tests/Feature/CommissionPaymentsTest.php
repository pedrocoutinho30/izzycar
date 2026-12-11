<?php

namespace Tests\Feature;

use App\Mail\MonthlyCommissionPaymentsMail;
use App\Mail\PartnerAttributionConflictMail;
use App\Models\Client;
use App\Models\ConvertedProposal;
use App\Models\LeadActivity;
use App\Models\User;
use App\Services\ImportQuoteSubmission;
use App\Services\Quote\ImportQuoteContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Aviso de conflito de atribuição, email mensal de comissões a pagar e pagamento em massa. */
class CommissionPaymentsTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function partner(string $code, array $extra = []): User
    {
        return $this->backofficeUser('angariador', $extra + ['referral_code' => $code, 'commission_fixed_value' => 100]);
    }

    /** Processo do parceiro, com a entrega registada na data indicada (null = sem entrega). */
    private function processo(User $owner, ?string $entrega, array $extra = []): ConvertedProposal
    {
        $client = Client::create(['name' => 'Cliente ' . uniqid()]);
        $conv = ConvertedProposal::create($extra + [
            'client_id' => $client->id, 'owner_id' => $owner->id, 'status' => $entrega ? 'Entrega' : 'Iniciada',
            'brand' => 'BMW', 'modelCar' => 'i4', 'comissao_paga' => false,
        ]);
        if ($entrega) {
            $h = $conv->statusHistories()->create(['old_status' => 'IPO', 'new_status' => 'Entrega']);
            $h->forceFill(['created_at' => Carbon::parse($entrega)])->save();
        }

        return $conv;
    }

    // ---- Conflito de atribuição ----

    public function test_admin_is_told_when_another_partner_submits_a_client_already_attributed(): void
    {
        Mail::fake();
        Notification::fake();
        config(['mail.admin_address' => 'admin@izzy.test']);
        $this->backofficeUser('admin');
        $a = $this->partner('PARC_A');
        $b = $this->partner('PARC_B');
        $svc = app(ImportQuoteSubmission::class);
        $data = [
            'name' => 'Ana', 'phone' => '912345679', 'email' => 'ana@example.com', 'buyer_type' => 'particular',
            'payment_type' => 'pronto_pagamento', 'estimated_purchase_date' => 'imediato', 'data_processing_consent' => true,
        ];
        $svc->submit($data, new ImportQuoteContext($a, 'Pedido.'));
        Mail::assertNotSent(PartnerAttributionConflictMail::class);

        $r = $svc->submit($data, new ImportQuoteContext($b, 'Pedido.'));

        $this->assertSame($a->id, $r->client->fresh()->owner_id);
        Mail::assertSent(PartnerAttributionConflictMail::class, fn ($m) => $m->hasTo('admin@izzy.test')
            && $m->cliente->id === $r->client->id && $m->parceiroPedido->id === $b->id && $m->parceiroAtual->id === $a->id);
        $this->assertTrue(LeadActivity::where('client_id', $r->client->id)->where('title', 'like', '%já atribuído a outro parceiro%')->exists());
    }

    // ---- Email mensal ----

    public function test_monthly_email_lists_last_months_deliveries_per_partner_and_older_unpaid_ones(): void
    {
        Mail::fake();
        config(['mail.admin_address' => 'admin@izzy.test']);
        $p1 = $this->partner('P1', ['iban' => 'PT50000000000000000000000']);
        $p2 = $this->partner('P2');
        $doMes = $this->processo($p1, '2026-03-15 10:00');
        $antiga = $this->processo($p1, '2026-02-10 10:00');
        $paga = $this->processo($p2, '2026-03-20 10:00', ['comissao_paga' => true]);
        $cancelada = $this->processo($p2, '2026-03-21 10:00', ['status' => 'Cancelada']);
        $semEntrega = $this->processo($p2, null);
        $esteMes = $this->processo($p2, '2026-04-01 08:00');
        Carbon::setTestNow('2026-04-01 09:00:00');

        $this->artisan('commissions:monthly-payments')->assertSuccessful();

        Mail::assertSent(MonthlyCommissionPaymentsMail::class, function ($m) use ($p1, $doMes, $antiga) {
            return $m->hasTo('admin@izzy.test')
                && $m->grupos->count() === 1
                && $m->grupos->first()['parceiro']->id === $p1->id
                && $m->grupos->first()['do_mes']->pluck('id')->all() === [$doMes->id]
                && $m->grupos->first()['em_atraso']->pluck('id')->all() === [$antiga->id]
                && $m->grupos->first()['total'] === 200.0;
        });
    }

    public function test_monthly_email_is_not_sent_when_nothing_is_due(): void
    {
        Mail::fake();
        Carbon::setTestNow('2026-04-01 09:00:00');

        $this->artisan('commissions:monthly-payments')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_monthly_command_accepts_an_explicit_month(): void
    {
        Mail::fake();
        $p = $this->partner('P1');
        $this->processo($p, '2026-01-10 10:00');
        Carbon::setTestNow('2026-04-01 09:00:00');

        $this->artisan('commissions:monthly-payments', ['--mes' => '2026-01'])->assertSuccessful();

        Mail::assertSent(MonthlyCommissionPaymentsMail::class, fn ($m) => $m->grupos->first()['do_mes']->count() === 1);
    }

    // ---- Pagamento em massa ----

    public function test_admin_marks_several_commissions_as_paid_at_once(): void
    {
        $admin = $this->backofficeUser('admin');
        $p = $this->partner('P1');
        $a = $this->processo($p, '2026-03-15 10:00');
        $b = $this->processo($p, '2026-03-16 10:00');
        $c = $this->processo($p, '2026-03-17 10:00');
        $jaPaga = $this->processo($p, '2026-03-18 10:00', ['comissao_paga' => true, 'comissao_paga_em' => '2026-03-25']);

        $this->actingAs($admin)->post(route('admin.v2.angariadores.pay-selected'), [
            'ids' => [$a->id, $b->id, $jaPaga->id], 'paid_at' => '2026-04-02',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertTrue($a->fresh()->comissao_paga);
        $this->assertSame('2026-04-02', $a->fresh()->comissao_paga_em->toDateString());
        $this->assertTrue($b->fresh()->comissao_paga);
        $this->assertFalse($c->fresh()->comissao_paga);
        $this->assertSame('2026-03-25', $jaPaga->fresh()->comissao_paga_em->toDateString());
    }

    public function test_bulk_payment_requires_a_selection_and_a_valid_date(): void
    {
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->post(route('admin.v2.angariadores.pay-selected'), ['ids' => []])->assertSessionHasErrors('ids');
        $this->actingAs($admin)->post(route('admin.v2.angariadores.pay-selected'), ['ids' => [1], 'paid_at' => 'ontem'])->assertSessionHasErrors('paid_at');
    }

    public function test_commissions_page_offers_the_selection_form(): void
    {
        $admin = $this->backofficeUser('admin');
        $this->processo($this->partner('P1'), '2026-03-15 10:00');

        $this->actingAs($admin)->get(route('admin.v2.angariadores.comissoes'))
            ->assertOk()->assertSee('Marcar selecionadas como pagas');
    }
}
