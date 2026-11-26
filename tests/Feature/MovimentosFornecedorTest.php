<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Partner;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Um movimento pode ter um parceiro OU um fornecedor, escolhidos no mesmo select. */
class MovimentosFornecedorTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private Partner $parceiro;
    private Supplier $fornecedor;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-20 10:00:00');
        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');
        DB::connection()->getPdo()->sqliteCreateFunction('YEAR', fn ($d) => $d ? (int) substr($d, 0, 4) : null);

        $this->parceiro = Partner::create(['name' => 'Oficina Boa']);
        $this->fornecedor = Supplier::create([
            'type' => 'Empresa', 'company_name' => 'Transportes Rápidos Lda', 'contact_name' => 'Rui', 'address' => 'Rua 1',
            'postal_code' => '4000-000', 'city' => 'Porto', 'country' => 'Portugal', 'email' => 'geral@transportes.test',
            'phone' => '910000000', 'vat' => '500000000', 'identification_number' => '1', 'identification_number_validity' => '2030-01-01',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function dados(array $extra = []): array
    {
        return array_merge([
            'movement_type' => 'expense', 'category' => 'transport', 'title' => 'Transporte BMW', 'amount' => '300',
            'expense_date' => '2026-10-10', 'status' => 'paid',
        ], $extra);
    }

    public function test_select_mostra_parceiros_e_fornecedores(): void
    {
        $this->actingAs($this->backofficeUser())->get(route('admin.v2.movements.create'))->assertOk()
            ->assertSee('<optgroup label="Parceiros">', false)
            ->assertSee('<optgroup label="Fornecedores">', false)
            ->assertSee('value="partner:' . $this->parceiro->id . '"', false)
            ->assertSee('value="supplier:' . $this->fornecedor->id . '"', false)
            ->assertSee('Transportes Rápidos Lda');
    }

    public function test_guarda_fornecedor_ou_parceiro_e_so_um_dos_dois(): void
    {
        $user = $this->backofficeUser();

        $this->actingAs($user)->post(route('admin.v2.movements.store'), $this->dados(['counterparty' => 'supplier:' . $this->fornecedor->id]))
            ->assertSessionHasNoErrors();
        $mov = Expense::where('title', 'Transporte BMW')->firstOrFail();
        $this->assertSame($this->fornecedor->id, (int) $mov->supplier_id);
        $this->assertNull($mov->partner_id);
        $this->assertSame('Transportes Rápidos Lda', $mov->counterparty_name);

        // Editar: o select vem preenchido; trocar para parceiro limpa o fornecedor.
        $this->actingAs($user)->get(route('admin.v2.movements.edit', $mov->id))->assertOk()
            ->assertSee('value="supplier:' . $this->fornecedor->id . '" selected', false);
        $this->actingAs($user)->put(route('admin.v2.movements.update', $mov->id), $this->dados(['counterparty' => 'partner:' . $this->parceiro->id]))
            ->assertSessionHasNoErrors();
        $mov->refresh();
        $this->assertSame($this->parceiro->id, (int) $mov->partner_id);
        $this->assertNull($mov->supplier_id);

        // Vazio: sem nenhum.
        $this->actingAs($user)->put(route('admin.v2.movements.update', $mov->id), $this->dados(['counterparty' => '']))->assertSessionHasNoErrors();
        $mov->refresh();
        $this->assertNull($mov->partner_id);
        $this->assertNull($mov->supplier_id);
    }

    public function test_recusa_valores_invalidos(): void
    {
        $user = $this->backofficeUser();

        foreach (['supplier:9999', 'partner:9999', 'cliente:1', 'supplier:abc', 'x'] as $invalido) {
            $this->actingAs($user)->post(route('admin.v2.movements.store'), $this->dados(['counterparty' => $invalido]))
                ->assertSessionHasErrors('counterparty');
        }
        $this->assertSame(0, Expense::count());
    }

    public function test_movimentos_antigos_com_parceiro_continuam_iguais(): void
    {
        $antigo = Expense::create([
            'movement_type' => 'expense', 'category' => 'repair', 'title' => 'Antigo', 'amount' => 50, 'amount_gross' => 50,
            'expense_date' => '2026-03-01', 'status' => 'paid', 'partner_id' => $this->parceiro->id,
        ]);

        $this->assertSame('partner:' . $this->parceiro->id, $antigo->counterparty_value);
        $this->assertSame('Oficina Boa', $antigo->counterparty_name);
        $this->assertNull($antigo->supplier_id);
    }
}
