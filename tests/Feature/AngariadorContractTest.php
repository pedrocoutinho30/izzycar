<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\AngariadorContractService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class AngariadorContractTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['name' => 'Izzycar', 'vat_number' => '999999999', 'phone' => '928459346', 'email' => 'geral@izzycar.pt', 'address' => 'Rua de Teste, 1, 3720-000 Oliveira de Azeméis'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }
    }

    public function test_admin_downloads_the_angariador_contract_as_pdf(): void
    {
        $angariador = $this->backofficeUser('angariador', [
            'name' => 'Rita', 'nif' => '123456789', 'iban' => 'PT50000201231234567890154',
            'location' => 'Porto', 'commission_fixed_value' => 100,
        ]);

        $response = $this->actingAs($this->backofficeUser('admin'))
            ->get(route('admin.v2.angariadores.contract', $angariador->id))
            ->assertOk();

        $this->assertStringStartsWith('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_user_without_the_angariador_role_gets_404(): void
    {
        $outro = $this->backofficeUser('admin');

        $this->actingAs($this->backofficeUser('admin'))
            ->get(route('admin.v2.angariadores.contract', $outro->id))
            ->assertNotFound();
    }

    public function test_contract_is_generated_even_without_nif_iban_or_commission(): void
    {
        $angariador = $this->backofficeUser('angariador', ['nif' => null, 'iban' => null, 'location' => null, 'commission_fixed_value' => null]);

        $this->assertSame(
            ['nif' => 'NIF', 'location' => 'morada', 'iban' => 'IBAN', 'commission_fixed_value' => 'comissão', 'commission_vat_treatment' => 'tratamento do IVA da comissão'],
            AngariadorContractService::camposEmFalta($angariador)
        );

        $this->assertStringStartsWith('%PDF', AngariadorContractService::generatePdf($angariador));
    }

    public function test_missing_fields_are_empty_when_the_profile_is_complete(): void
    {
        $angariador = $this->backofficeUser('angariador', [
            'nif' => '123456789', 'iban' => 'PT50', 'location' => 'Porto', 'commission_fixed_value' => 100,
            'commission_vat_treatment' => 'incluido',
        ]);

        $this->assertSame([], AngariadorContractService::camposEmFalta($angariador));
    }

    public function test_the_angariador_page_shows_the_contract_button(): void
    {
        $angariador = $this->backofficeUser('angariador');

        $this->actingAs($this->backofficeUser('admin'))
            ->get(route('admin.v2.angariadores.show', $angariador->id))
            ->assertOk()
            ->assertSee(route('admin.v2.angariadores.contract', $angariador->id), false)
            ->assertSee('Descarregar contrato');
    }

    public function test_admin_uploads_the_signed_contract_and_the_angariador_sees_it(): void
    {
        Storage::fake('local');
        $angariador = $this->backofficeUser('angariador');

        $this->actingAs($this->backofficeUser('admin'))
            ->post(route('admin.v2.angariadores.contract.signed.store', $angariador->id), [
                'contrato_assinado' => UploadedFile::fake()->create('contrato.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $angariador->refresh();
        $this->assertNotNull($angariador->contrato_assinado_path);
        $this->assertNotNull($angariador->contrato_assinado_em);
        Storage::disk('local')->assertExists($angariador->contrato_assinado_path);

        $this->actingAs($angariador)->get(route('admin.angariador.dashboard'))
            ->assertOk()->assertSee('Ver o meu contrato');
        $this->actingAs($angariador)->get(route('admin.angariador.contrato'))->assertOk();
        $this->actingAs($this->backofficeUser('admin'))
            ->get(route('admin.v2.angariadores.contract.signed', $angariador->id))->assertOk();
    }

    public function test_angariador_without_a_signed_contract_gets_404_and_a_notice(): void
    {
        $angariador = $this->backofficeUser('angariador');

        $this->actingAs($angariador)->get(route('admin.angariador.contrato'))->assertNotFound();
        $this->actingAs($angariador)->get(route('admin.angariador.dashboard'))
            ->assertOk()->assertSee('ainda não foi carregado');
    }

    public function test_only_pdf_or_images_are_accepted_as_signed_contract(): void
    {
        Storage::fake('local');
        $angariador = $this->backofficeUser('angariador');

        $this->actingAs($this->backofficeUser('admin'))
            ->post(route('admin.v2.angariadores.contract.signed.store', $angariador->id), [
                'contrato_assinado' => UploadedFile::fake()->create('contrato.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('contrato_assinado');

        $this->assertNull($angariador->refresh()->contrato_assinado_path);
    }

    public function test_replacing_and_removing_the_signed_contract_deletes_the_old_file(): void
    {
        Storage::fake('local');
        $angariador = $this->backofficeUser('angariador');
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->post(route('admin.v2.angariadores.contract.signed.store', $angariador->id), [
            'contrato_assinado' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ]);
        $primeiro = $angariador->refresh()->contrato_assinado_path;

        $this->actingAs($admin)->post(route('admin.v2.angariadores.contract.signed.store', $angariador->id), [
            'contrato_assinado' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'),
        ]);
        $segundo = $angariador->refresh()->contrato_assinado_path;

        Storage::disk('local')->assertMissing($primeiro);
        Storage::disk('local')->assertExists($segundo);

        $this->actingAs($admin)->delete(route('admin.v2.angariadores.contract.signed.destroy', $angariador->id))->assertRedirect();

        Storage::disk('local')->assertMissing($segundo);
        $this->assertNull($angariador->refresh()->contrato_assinado_path);
    }

    public function test_signed_contract_routes_give_404_for_users_without_the_angariador_role(): void
    {
        $outro = $this->backofficeUser('admin');
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract.signed', $outro->id))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.v2.angariadores.contract.signed.store', $outro->id), [
            'contrato_assinado' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ])->assertNotFound();
    }

    public function test_the_contract_uses_the_same_provider_signature_as_the_quote_contract(): void
    {
        Storage::fake('public');
        $angariador = $this->backofficeUser('angariador');

        $semAssinatura = strlen(AngariadorContractService::generatePdf($angariador));

        // Imagem real: um PNG 1x1 grande o bastante para pesar no PDF.
        $img = imagecreatetruecolor(600, 200);
        ob_start();
        imagepng($img);
        Storage::disk('public')->put('settings/assinatura.png', ob_get_clean());
        Setting::create(['title' => 'assinatura_prestador', 'label' => 'assinatura_prestador', 'type' => 'image', 'value' => 'settings/assinatura.png']);

        $comAssinatura = strlen(AngariadorContractService::generatePdf($angariador));

        $this->assertGreaterThan($semAssinatura, $comAssinatura);
    }

    private function texto(array $dados): string
    {
        return preg_replace('/\s+/', ' ', strip_tags(view('pdf.contract_angariador', $dados)->render()));
    }

    public function test_contract_has_the_new_title_and_the_17_clauses_in_order(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador')));

        $this->assertStringContainsString('CONTRATO DE ANGARIAÇÃO E PARCERIA COMERCIAL', $texto);
        $this->assertStringContainsString('Programa de Angariadores e Parceiros Izzycar', $texto);

        $titulos = [
            'Identificação das Partes', 'Objeto do Contrato', 'Natureza da Relação', 'Obrigações do Angariador/Parceiro',
            'Obrigações da Izzycar', 'Remuneração e Comissões', 'Atribuição e Acompanhamento dos Pedidos',
            'Confidencialidade e Proteção de Dados', 'Duração e Cessação', 'Uso do Nome, Marca e Domínio Izzycar',
            'Prospeção e Comunicações Comerciais', 'Responsabilidade', 'Despesas',
            'Independência Editorial e Transparência Comercial', 'Integrações Digitais',
            'Lei Aplicável e Resolução de Litígios', 'Assinaturas',
        ];
        $posicao = 0;
        foreach ($titulos as $i => $titulo) {
            $cabecalho = ($i + 1) . '. ' . $titulo;
            $encontrado = strpos($texto, $cabecalho, $posicao);
            $this->assertNotFalse($encontrado, "Falta a cláusula «{$cabecalho}» (ou está fora de ordem).");
            $posicao = $encontrado;
        }
    }

    public function test_internal_references_follow_the_clause_numbers(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador')));

        $this->assertStringContainsString('cláusula 6 (Remuneração e Comissões)', $texto);
        $this->assertStringContainsString('previstas nas cláusulas 10, 11 e 12', $texto);
        $this->assertStringContainsString('O incumprimento das cláusulas 10, 11 ou 12 constitui incumprimento grave', $texto);
        $this->assertStringContainsString('cláusula 14', $texto);
        $this->assertStringContainsString('IBAN indicado na cláusula 1', $texto);
        // Nenhuma referência ao esquema antigo.
        $this->assertStringNotContainsString('secção', mb_strtolower($texto));
    }

    public function test_contract_keeps_the_brand_prospecting_liability_and_expenses_protections(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador', ['commission_fixed_value' => 100])));

        $this->assertStringContainsString('entidade independente da Izzycar', $texto);
        $this->assertStringContainsString('Lei n.º 41/2004', $texto);
        $this->assertStringContainsString('não são reembolsadas', $texto);
        $this->assertStringContainsString('única remuneração', $texto);
        $this->assertStringContainsString('Não conferem direito a comissão os pedidos obtidos através de comunicações ou meios que violem as cláusulas 10 e 11', $texto);
        $this->assertStringContainsString('deixa de imediato de usar o nome Izzycar', $texto);
        $this->assertStringContainsString('não se aplica aos conteúdos editoriais independentes', $texto);
        $this->assertStringContainsString('não prejudica o direito às comissões já vencidas', $texto);
        $this->assertStringContainsString('cinco dias úteis', $texto);
    }

    public function test_contract_for_an_individual_shows_only_individual_fields(): void
    {
        $angariador = $this->backofficeUser('angariador', [
            'name' => 'Rita', 'last_name' => 'Sousa', 'nif' => '123456789', 'iban' => 'PT50000201231234567890154',
            'location' => 'Rua A, Porto', 'entity_type' => 'singular', 'legal_name' => 'Empresa Ignorada Lda',
        ]);

        $texto = $this->texto(AngariadorContractService::viewData($angariador));

        foreach (['Nome completo: Rita Sousa', 'NIF: 123456789', 'Morada: Rua A, Porto', 'IBAN: PT50000201231234567890154', 'Angariador'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertStringNotContainsString('Designação social', $texto);
        $this->assertStringNotContainsString('Empresa Ignorada', $texto);
        $this->assertStringNotContainsString('NIPC', $texto);
    }

    public function test_contract_for_a_company_shows_company_fields(): void
    {
        $empresa = $this->backofficeUser('angariador', [
            'entity_type' => 'coletiva', 'collaboration_type' => 'parceiro', 'legal_name' => 'Simula Carros, Lda',
            'trade_name' => 'SimulaCarros', 'nif' => '508123456', 'location' => 'Av. da Sede, Lisboa',
            'legal_representative' => 'Ana Gestora', 'website' => 'https://simulacarros.example', 'iban' => 'PT50000201231234567890154',
        ]);

        $dados = AngariadorContractService::viewData($empresa);
        $texto = $this->texto($dados);

        foreach (['Designação social: Simula Carros, Lda', 'Nome comercial (se aplicável): SimulaCarros', 'NIPC: 508123456',
            'Sede social: Av. da Sede, Lisboa', 'Representante legal: Ana Gestora', 'Website (se aplicável): https://simulacarros.example', 'Parceiro'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertStringNotContainsString('Nome completo', $texto);
        $this->assertStringStartsWith('%PDF', AngariadorContractService::generatePdf($empresa));
    }

    public function test_commission_value_comes_from_the_profile_and_the_default_from_config(): void
    {
        $texto150 = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador', ['commission_fixed_value' => 150])));
        $this->assertStringContainsString('150,00 €', $texto150);
        $this->assertStringNotContainsString('100,00 €', $texto150);

        config(['angariadores.comissao_padrao' => 80]);
        $this->assertStringContainsString('80,00 €', $this->texto(AngariadorContractService::viewData(null)));

        // O valor não está escrito no template.
        $this->assertDoesNotMatchRegularExpression('/100\s*(,00)?\s*(€|euros)/u', file_get_contents(resource_path('views/pdf/contract_angariador.blade.php')));
    }

    public function test_vat_treatment_is_explicit_and_never_assumed(): void
    {
        $semIva = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador', ['commission_fixed_value' => 100])));
        $this->assertStringContainsString('Tratamento do IVA: ____', $semIva);
        $this->assertStringNotContainsString('inclui o IVA', $semIva);
        $this->assertStringNotContainsString('acrescido do IVA', $semIva);

        $incluido = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador', ['commission_vat_treatment' => 'incluido'])));
        $this->assertStringContainsString('inclui o IVA à taxa legal em vigor', $incluido);

        $acrescido = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador', ['commission_vat_treatment' => 'acrescido'])));
        $this->assertStringContainsString('acrescido do IVA à taxa legal em vigor', $acrescido);

        $isento = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador', ['commission_vat_treatment' => 'nao_sujeito'])));
        $this->assertStringContainsString('isento ou não sujeito a IVA', $isento);
    }

    public function test_commission_is_paid_monthly_after_delivery_regardless_of_the_car_value(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador')));

        $this->assertStringContainsString('processo de importação completa concluído', $texto);
        $this->assertStringContainsString('independentemente do valor da viatura', $texto);
        $this->assertStringContainsString('devida após a conclusão do processo de importação e a entrega da viatura', $texto);
        $this->assertStringContainsString('efetuado mensalmente', $texto);
        $this->assertStringContainsString('relativamente aos processos concluídos no mês anterior', $texto);
        $this->assertStringNotContainsString('48 horas', $texto);
    }

    public function test_contract_states_the_12_month_attribution_and_existing_clients_rules(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador')));

        $this->assertStringContainsString('Cada referência fica associada ao Angariador/Parceiro durante 12 meses', $texto);
        $this->assertStringContainsString('Terminado o prazo sem nova referência', $texto);
        $this->assertStringContainsString('já existir na base de dados da Izzycar não impede', $texto);
        $this->assertStringContainsString('identificado pela plataforma como duplicado e ignorado', $texto);

        config(['angariadores.atribuicao_meses' => 6]);
        $this->assertStringContainsString('durante 6 meses', $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador'))));
    }

    public function test_contract_covers_no_minimum_volume_partner_area_and_api_consent(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador')));

        $this->assertStringContainsString('nem estabelece um volume mínimo de referências', $texto);
        $this->assertStringContainsString('o número de leads geradas', $texto);
        $this->assertStringContainsString('leads convertidas em processos de importação', $texto);
        $this->assertStringContainsString('integração por API', $texto);
        $this->assertStringContainsString('mediante a sua autorização expressa', $texto);
    }

    public function test_there_is_no_legalization_commission(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador')));

        $this->assertStringContainsString('serviços exclusivamente de legalização automóvel', $texto);
        $this->assertStringNotContainsString('comissão de legalização', mb_strtolower($texto));
    }

    public function test_template_download_needs_no_partner_and_creates_nothing(): void
    {
        $outro = $this->backofficeUser('angariador', ['name' => 'Segredo', 'nif' => '987654321', 'email' => 'segredo@example.test', 'iban' => 'PT50SEGREDO']);
        $utilizadores = \App\Models\User::count();

        $response = $this->actingAs($this->backofficeUser('admin'))
            ->get(route('admin.v2.angariadores.contract.template'))
            ->assertOk();

        $this->assertStringStartsWith('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame($utilizadores + 1, \App\Models\User::count()); // só o admin criado pelo próprio teste
        $this->assertSame(0, \App\Models\AngariadorContrato::count());

        $texto = $this->texto(AngariadorContractService::viewData(null));
        $this->assertStringContainsString('Modelo de contrato — Para análise', $texto);
        $this->assertStringContainsString('Rua de Teste, 1, 3720-000 Oliveira de Azeméis', $texto); // morada vem das definições
        $this->assertStringContainsString('NIF: 999999999', $texto);
        $this->assertStringContainsString('100,00 €', $texto);
        $this->assertStringContainsString('Pessoa singular', $texto);
        $this->assertStringContainsString('Pessoa coletiva', $texto);
        foreach (['Segredo', '987654321', 'segredo@example.test', 'PT50SEGREDO', $outro->email] as $privado) {
            $this->assertStringNotContainsString($privado, $texto);
        }
    }

    public function test_the_regular_contract_is_not_marked_as_a_template(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData($this->backofficeUser('angariador')));

        $this->assertStringNotContainsString('Para análise', $texto);
        $this->assertStringNotContainsString('revisão jurídica', $texto);
    }

    public function test_the_template_flags_the_dispute_clause_for_legal_review(): void
    {
        $texto = $this->texto(AngariadorContractService::viewData(null));

        $this->assertStringContainsString('assinalada para revisão jurídica', $texto);
        $this->assertStringContainsString('lei portuguesa', $texto);
    }

    public function test_pdf_is_paginated_and_lists_the_page_number(): void
    {
        $pdf = AngariadorContractService::generatePdf($this->backofficeUser('angariador', ['commission_fixed_value' => 100]));

        preg_match_all('#/Type\s*/Page[^s]#', $pdf, $paginas);
        $this->assertGreaterThanOrEqual(3, count($paginas[0]));
        $this->assertLessThanOrEqual(8, count($paginas[0]));
    }

    public function test_generating_a_contract_stores_the_pdf_version_and_conditions_without_marking_it_signed(): void
    {
        Storage::fake('local');
        $angariador = $this->backofficeUser('angariador', ['commission_fixed_value' => 100, 'commission_vat_treatment' => 'acrescido']);
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $angariador->id))->assertOk();

        $contrato = \App\Models\AngariadorContrato::firstOrFail();
        $this->assertSame($angariador->id, $contrato->user_id);
        $this->assertSame(config('angariadores.contrato_versao'), $contrato->template_versao);
        $this->assertSame(100.0, (float) $contrato->condicoes['comissao']);
        $this->assertSame('acrescido', $contrato->condicoes['iva']);
        $this->assertSame($admin->id, $contrato->gerado_por);
        $this->assertNull($contrato->assinado_em);
        $this->assertNull($angariador->refresh()->contrato_assinado_path);
        Storage::disk('local')->assertExists($contrato->pdf_path);
    }

    public function test_downloading_again_reuses_the_stored_pdf_while_conditions_are_unchanged(): void
    {
        Storage::fake('local');
        $angariador = $this->backofficeUser('angariador', ['commission_fixed_value' => 100]);
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $angariador->id))->assertOk();
        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $angariador->id))->assertOk();

        $this->assertSame(1, \App\Models\AngariadorContrato::count());
    }

    public function test_changing_conditions_issues_a_new_version_and_keeps_the_previous_one_intact(): void
    {
        Storage::fake('local');
        $angariador = $this->backofficeUser('angariador', ['commission_fixed_value' => 100]);
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $angariador->id))->assertOk();
        $primeiro = \App\Models\AngariadorContrato::firstOrFail();
        $bytesPrimeiro = Storage::disk('local')->get($primeiro->pdf_path);

        $angariador->update(['commission_fixed_value' => 120]);
        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $angariador->id))->assertOk();

        $this->assertSame(2, \App\Models\AngariadorContrato::count());
        $primeiro->refresh();
        $this->assertSame(100.0, (float) $primeiro->condicoes['comissao']); // condições do primeiro intactas
        $this->assertSame($bytesPrimeiro, Storage::disk('local')->get($primeiro->pdf_path)); // PDF intacto

        $this->actingAs($admin)
            ->get(route('admin.v2.angariadores.contract.version', [$angariador->id, $primeiro->id]))
            ->assertOk();
        $this->assertSame($bytesPrimeiro, $this->actingAs($admin)->get(route('admin.v2.angariadores.contract.version', [$angariador->id, $primeiro->id]))->getContent());
    }

    public function test_a_contract_version_of_another_user_is_not_downloadable_through_this_one(): void
    {
        Storage::fake('local');
        $a = $this->backofficeUser('angariador');
        $b = $this->backofficeUser('angariador');
        $admin = $this->backofficeUser('admin');
        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $a->id));
        $contratoDeA = \App\Models\AngariadorContrato::firstOrFail();

        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract.version', [$b->id, $contratoDeA->id]))->assertNotFound();
    }

    public function test_only_uploading_the_signed_file_marks_the_contract_as_signed_and_a_signed_file_is_never_replaced_by_generation(): void
    {
        Storage::fake('local');
        $angariador = $this->backofficeUser('angariador');
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $angariador->id));
        $this->assertNull(\App\Models\AngariadorContrato::firstOrFail()->assinado_em);

        $this->actingAs($admin)->post(route('admin.v2.angariadores.contract.signed.store', $angariador->id), [
            'contrato_assinado' => UploadedFile::fake()->create('assinado.pdf', 10, 'application/pdf'),
        ]);
        $this->assertNotNull(\App\Models\AngariadorContrato::firstOrFail()->assinado_em);
        $caminhoAssinado = $angariador->refresh()->contrato_assinado_path;

        // Alterar o perfil e gerar nova versão não toca no contrato assinado.
        $angariador->update(['commission_fixed_value' => 130]);
        $this->actingAs($admin)->get(route('admin.v2.angariadores.contract', $angariador->id));

        $this->assertSame($caminhoAssinado, $angariador->refresh()->contrato_assinado_path);
        Storage::disk('local')->assertExists($caminhoAssinado);
        $this->assertSame(1, \App\Models\AngariadorContrato::whereNotNull('assinado_em')->count());
    }

    public function test_commission_already_fixed_on_a_converted_proposal_does_not_change_with_the_profile(): void
    {
        $angariador = $this->backofficeUser('angariador', ['commission_fixed_value' => 100]);
        $convertida = \App\Models\ConvertedProposal::forceCreate(['owner_id' => $angariador->id]);
        $this->assertSame(100.0, (float) $convertida->fresh()->angariador_commission);

        $angariador->update(['commission_fixed_value' => 250]);

        $this->assertSame(100.0, (float) $convertida->fresh()->angariador_commission);
    }

    public function test_angariador_role_cannot_generate_contracts_or_the_template(): void
    {
        $angariador = $this->backofficeUser('angariador');

        $this->actingAs($angariador)->get(route('admin.v2.angariadores.contract.template'))->assertStatus(403);
        $this->actingAs($angariador)->get(route('admin.v2.angariadores.contract', $angariador->id))->assertStatus(403);
        $this->assertSame(0, \App\Models\AngariadorContrato::count());
    }

    public function test_user_form_saves_the_contract_fields_with_defaults(): void
    {
        $admin = $this->backofficeUser('admin');
        $angariador = $this->backofficeUser('angariador');
        $this->assertSame('singular', $angariador->fresh()->entity_type);

        $this->actingAs($admin)->put(route('admin.v2.users.update', $angariador->id), [
            'name' => 'Parceiro', 'last_name' => 'Digital', 'email' => $angariador->email, 'roles' => ['angariador'],
            'entity_type' => 'coletiva', 'collaboration_type' => 'parceiro', 'legal_name' => 'Digital Lda',
            'legal_representative' => 'Rui', 'website' => 'https://digital.example', 'commission_vat_treatment' => 'acrescido',
            'commission_fixed_value' => 100, 'referral_code' => 'digital',
        ])->assertRedirect();

        $angariador->refresh();
        $this->assertSame('coletiva', $angariador->entity_type);
        $this->assertSame('parceiro', $angariador->collaboration_type);
        $this->assertSame('Digital Lda', $angariador->legal_name);
        $this->assertSame('acrescido', $angariador->commission_vat_treatment);
    }

    public function test_the_index_and_show_pages_offer_the_template_and_the_history(): void
    {
        $angariador = $this->backofficeUser('angariador');
        $admin = $this->backofficeUser('admin');

        $this->actingAs($admin)->get(route('admin.v2.angariadores.index'))
            ->assertOk()->assertSee('Descarregar modelo de contrato')->assertSee('Novo angariador/parceiro')
            ->assertSee(route('admin.v2.users.create', ['role' => 'angariador']), false)
            ->assertSee(route('admin.v2.angariadores.contract.template'), false);
        $this->actingAs($admin)->get(route('admin.v2.angariadores.show', $angariador->id))
            ->assertOk()->assertSee('Contratos gerados');
    }

    public function test_new_angariador_form_preselects_the_angariador_role(): void
    {
        $this->backofficeUser('angariador');

        $this->actingAs($this->backofficeUser('admin'))
            ->get(route('admin.v2.users.create', ['role' => 'angariador']))
            ->assertOk()
            ->assertSeeInOrder(['value="angariador"', 'checked'], false);
    }
}
