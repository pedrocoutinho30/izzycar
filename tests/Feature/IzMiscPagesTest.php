<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ConvertedProposal;
use App\Models\Proposal;
use App\Models\ProposalAttributeValue;
use App\Models\VehicleAttribute;
use App\Support\NewsletterLinks;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Páginas públicas soltas (Task 13): cotação pública e cotação expirada, linha do tempo da
 * cotação convertida, programa de angariadores (landing, manual, candidatura), páginas da
 * newsletter e /brevemente.
 *
 * A primeira parte caracteriza o comportamento antigo (estado HTTP, robots, conteúdo com
 * função, formulários); tem de continuar verde depois da migração para layouts.iz.
 */
class IzMiscPagesTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');
        Mail::fake();
        Notification::fake();
        config(['mail.from.address' => 'geral@izzycar.pt']);

        foreach (['email' => 'geral@izzycar.pt', 'phone' => '+351 928 459 346', 'facebook' => 'https://facebook.com/izzycar', 'insta' => 'https://instagram.com/izzycar'] as $label => $value) {
            \App\Models\Setting::create(['title' => ucfirst($label), 'label' => $label, 'type' => 'text', 'value' => $value]);
        }

        $this->client = Client::create([
            'name' => 'Maria Silva', 'email' => 'maria@example.com',
            'is_lead' => true, 'lead_status' => 'nova',
        ]);
    }

    // ---------- Auxiliares ----------

    private function proposal(array $attributes = []): Proposal
    {
        return Proposal::create($attributes + [
            'client_id' => $this->client->id, 'brand' => 'BMW', 'model' => 'i4', 'version' => 'eDrive40',
            'fuel' => 'Elétrico', 'proposed_car_year_month' => '2023-05',
            'transport_cost' => 1350, 'commission_cost' => 615, 'isv_cost' => 0, 'proposed_car_value' => 30000,
            'iuc_cost' => 120,
            'proposal_code' => 'BIC12345', 'status' => 'Pendente',
        ]);
    }

    private function converted(array $attributes = []): ConvertedProposal
    {
        return ConvertedProposal::create($attributes + [
            'client_id' => $this->client->id, 'status' => 'Transporte', 'brand' => 'BMW', 'modelCar' => 'i4',
            'version' => 'eDrive40', 'year' => 2023, 'km' => 15000,
        ]);
    }

    private function assertSeeAll(string $html, array $needles): void
    {
        foreach ($needles as $needle) {
            $this->assertStringContainsString($needle, $html, "Falta: $needle");
        }
    }

    private function robots(string $html): array
    {
        preg_match_all('/<meta name="robots" content="([^"]*)"/', $html, $m);

        return $m[1];
    }

    // ==========================================================================
    // Caracterização (comportamento antigo; deve manter-se)
    // ==========================================================================

    public function test_proposal_page_is_noindex_and_shows_the_quote(): void
    {
        $proposal = $this->proposal();
        $attr = VehicleAttribute::create(['name' => 'Teto panorâmico', 'key' => 'teto', 'type' => 'boolean', 'order' => 1, 'attribute_group' => 'Conforto']);
        ProposalAttributeValue::create(['proposal_id' => $proposal->id, 'attribute_id' => $attr->id, 'value' => '1']);

        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();

        $this->assertContains('noindex, nofollow', $this->robots($html));
        $this->assertStringContainsString('<title>BMW i4 — Cotação de Importação</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('/<h1[^>]*>BMW i4<\/h1>/', $html);
        $this->assertSeeAll($html, [
            'Maria Silva', 'BIC12345', 'eDrive40', 'Total Chave na Mão', '31.965 €', '30.000 €', '1.965 €',
            'Resumo de Custos', 'Preço do Veículo', 'Serviço Izzycar',
            'O valor apresentado não inclui o IUC, uma vez que este é um imposto anual da responsabilidade do proprietário e é pago após a matrícula portuguesa, dentro do prazo legal.',
            'Valor estimado: <strong>120 €/ano</strong>',
            'Preço sem IVA (dedutível)', 'Para Empresas',
            'Equipamento Incluído', 'Teto panorâmico', 'Conforto',
            'Da Escolha à Entrega', 'O seu veículo em 5 etapas · ~31 dias no total', '21 dias úteis',
            'Os prazos são aproximados e podem variar por motivos logísticos ou administrativos.',
            'Formalização Contratual', 'Contrato de Prestação de Serviços', 'Contrato de Compra e Venda',
            'Modelo de Pagamento', 'Na assinatura do contrato', 'Na entrega do veículo',
            'Pagamento directo ao stand e ao Estado por transferência bancária',
            'Pronto para Avançar?', 'tel:+351 928 459 346', 'mailto:geral@izzycar.pt',
            'Aceitar Esta Cotação', 'Aceitar Cotação',
        ]);
    }

    public function test_proposal_accept_modal_form_keeps_action_fields_and_scripts(): void
    {
        $this->proposal();

        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();

        $this->assertStringContainsString('<form id="acceptForm" action="' . route('proposals.accept', 'BIC12345') . '" method="POST">', $html);
        $this->assertMatchesRegularExpression('/<form id="acceptForm".*?name="_token".*?<\/form>/s', $html);
        // Só os dados em falta do cliente (o email já existe).
        foreach (['phone', 'address', 'postal_code', 'city', 'vat_number', 'identification_number', 'validate_identification_number'] as $name) {
            $this->assertStringContainsString('name="' . $name . '"', $html);
        }
        $this->assertStringNotContainsString('name="email"', $html);
        $this->assertSeeAll($html, [
            'Confirmar Aceitação', 'Ao aceitar confirma que leu e concordou com todos os termos desta cotação.',
            '<dialog id="acceptModal"', 'id="modalSubmit"', 'type="date" name="validate_identification_number"',
            'href="#acceptModal"', 'data-quote-open', 'data-quote-close', 'Impostos (ISV)',
            'js/izzy-quote.js',
        ]);
        // O formulário não depende do JS: o <dialog> só é "modal" com showModal(); sem JS o CSS mostra-o no fim da página.
        $this->assertStringNotContainsString('<dialog id="acceptModal" class="iz-quote-dialog" aria-labelledby="modalTitle" open', $html);
        $this->assertStringContainsString('data-open-on-load="0"', $html);
        $this->assertStringContainsString('for="accept-phone"', $html);
    }

    public function test_proposal_accept_form_reopens_with_server_errors_and_old_input(): void
    {
        $this->proposal(['proposal_code' => 'BIC12345']);

        $this->from(route('proposals.detail', 'BIC12345'))
            ->post(route('proposals.accept', 'BIC12345'), ['phone' => '912345678', 'validate_identification_number' => 'não-é-data'])
            ->assertRedirect(route('proposals.detail', 'BIC12345'))
            ->assertSessionHasErrors('validate_identification_number');

        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();

        $this->assertStringContainsString('data-open-on-load="1"', $html);
        $this->assertStringContainsString('A validade do documento não é uma data válida.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_rejected_proposal_is_not_presented_as_accepted(): void
    {
        $this->proposal(['status' => 'Reprovada']);

        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();

        $this->assertStringContainsString('Esta cotação já não pode ser aceite online.', $html);
        $this->assertStringNotContainsString('Aceite', $html);
        $this->assertStringNotContainsString('data-quote-open', $html);
        $this->assertStringNotContainsString('id="acceptModal"', $html);
        $this->assertStringContainsString('Total Chave na Mão', $html);
        $this->assertContains('noindex, nofollow', $this->robots($html));
    }

    public function test_proposal_page_shows_flash_messages(): void
    {
        $this->proposal();

        $this->withSession(['success' => 'A proposta foi aceite. O cliente receberá um email com o contrato.'])
            ->get(route('proposals.detail', 'BIC12345'))->assertOk()
            ->assertSee('A proposta foi aceite. O cliente receberá um email com o contrato.');

        $this->withSession(['error' => 'Esta cotação já foi aceite.'])
            ->get(route('proposals.detail', 'BIC12345'))->assertOk()
            ->assertSee('Esta cotação já foi aceite.');
    }

    public function test_accepted_proposal_shows_the_accepted_state_without_form(): void
    {
        $proposal = $this->proposal();
        $this->converted(['proposal_id' => $proposal->id, 'status' => 'Iniciada']);

        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();

        $this->assertStringContainsString('Cotação Aceite — Em Processamento', $html);
        $this->assertStringNotContainsString('id="acceptForm"', $html);
        $this->assertStringNotContainsString('Pronto para Avançar?', $html);
    }

    public function test_unknown_proposal_is_404(): void
    {
        $this->get(route('proposals.detail', 'NAOEXISTE'))->assertNotFound();
    }

    public function test_expired_proposal_page(): void
    {
        $proposal = $this->proposal();
        $proposal->forceFill(['created_at' => now()->subDays(20)])->saveQuietly();

        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();

        $this->assertContains('noindex, nofollow', $this->robots($html));
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSeeAll($html, [
            '<title>Cotação Expirada</title>',
            'Cotação Expirada', 'Esta cotação já não está disponível', '15 dias', 'BMW i4',
            'foi criada a ' . now()->subDays(20)->format('d/m/Y') . ' e expirou a ' . now()->subDays(5)->format('d/m/Y'),
            'O que posso fazer?', 'Pode pedir uma nova cotação actualizada ou entrar em contacto connosco directamente para esclarecimentos.',
            'href="' . route('frontend.form-import') . '"', 'Pedir nova cotação',
            'https://wa.me/351928459346?text=', 'Entrar em contacto',
            'Tem dúvidas? Contacte-nos por email ou telefone e teremos todo o gosto em ajudar.',
        ]);
        $this->assertStringNotContainsString('acceptForm', $html);
    }

    public function test_timeline_page_shows_the_process(): void
    {
        $proposal = $this->proposal(['images' => 'proposals/bmw.jpg']);
        $converted = $this->converted(['proposal_id' => $proposal->id]);
        $converted->statusHistories()->create(['old_status' => null, 'new_status' => 'Iniciada']);
        $converted->statusHistories()->create(['old_status' => 'Iniciada', 'new_status' => 'Transporte']);

        $html = $this->get($converted->fresh()->trackingUrl())->assertOk()->getContent();

        $this->assertContains('noindex, nofollow', $this->robots($html));
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSeeAll($html, [
            'Izzycar - Linha do Tempo da Cotação',
            'Estado da Sua Importação', 'Acompanhe cada etapa do processo de importação do seu veículo',
            'BMW i4', 'eDrive40', 'Maria Silva', '2023 | 15.000 km', 'Data da Cotação',
            'href="' . route('proposals.detail', 'BIC12345') . '"', 'Ver Cotação',
            'Iniciada', 'Negociação Carro', 'Transporte', 'Concluido', 'Registo automóvel',
            'Concluído', 'Pendente', 'Aguarda processamento', 'id="last-active-step"',
        ]);
        $this->assertStringNotContainsString('Processo Cancelado', $html);
        $this->assertStringContainsString('iz-page-timeline__step is-done', $html);
        $this->assertStringContainsString('iz-page-timeline__step is-future', $html);
        $this->assertStringContainsString('Precisa de ajuda?', $html);
    }

    public function test_timeline_cancelled_state_and_404(): void
    {
        $converted = $this->converted(['status' => 'Cancelado']);
        $converted->statusHistories()->create(['old_status' => 'Iniciada', 'new_status' => 'Cancelado']);

        $this->get($converted->fresh()->trackingUrl())->assertOk()
            ->assertSee('Processo Cancelado')
            ->assertSee('O processo de importação foi cancelado. Para mais informações ou esclarecimentos, por favor contacte a nossa equipa.');

        $this->get(route('converted-proposals.timeline', ['bmw', 'i4', 'x', 'codigo-errado']))->assertNotFound();
    }

    public function test_angariador_landing_is_indexable_with_its_copy_and_links(): void
    {
        $html = $this->get(route('public.angariador.landing'))->assertOk()->getContent();

        $this->assertNotContains('noindex, nofollow', $this->robots($html));
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSeeAll($html, [
            '<title>Torna-te Angariador | Izzycar</title>',
            'Conheces quem queira importar um carro? Torna-te angariador Izzycar, partilha o teu link e recebe uma comissão por cada negócio fechado, sem saberes de carros.',
            'Programa de Angariadores', 'Torna-te Angariador',
            'Não precisas de saber nada sobre importação de carros.',
            'Uma Forma Simples de Ganhar Dinheiro Extra', 'Zero Conhecimento Técnico', 'O Teu Link Pessoal',
            'fica associada a ti durante 30 dias', 'Comissão Por Cada Negócio', 'paga até 48 horas após a entrega do veículo ao cliente',
            'Tudo Num Painel', 'id="como-funciona"', 'href="#como-funciona"', 'Do Registo à Comissão em 4 Passos',
            'Candidata-te', 'Recebe o Teu Link', 'Partilha e Acompanha', 'Recebe a Tua Comissão',
            '100€', 'por cada proposta convertida em negócio',
            'Valor de referência, gerado automaticamente quando a lead aceita a proposta e pago até 48h após a entrega do veículo.',
            'Tudo o Que Precisas, Num Só Lugar', 'Comissão Pendente &amp; Recebida',
            'Pronto Para Começares a Ganhar?',
            'href="' . route('public.angariador.register') . '"', 'Candidatar-me a Angariador',
            'href="' . route('public.manual.angariador') . '"', 'Já Sou Angariador — Ver Manual',
            'href="' . route('login') . '"', 'Iniciar Sessão',
        ]);
    }

    public function test_angariador_manual_is_noindex_follow_and_keeps_its_content(): void
    {
        $this->get(route('public.manual.angariador'))->assertRedirect(route('login'));

        $html = $this->actingAs($this->backofficeUser('admin'))
            ->get(route('public.manual.angariador'))->assertOk()->getContent();

        $this->assertContains('noindex, follow', $this->robots($html));
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(4, substr_count($html, '<details'));
        $this->assertSeeAll($html, [
            '<title>Manual do Angariador | Izzycar</title>', 'Manual do Angariador', 'Guia do programa de angariadores Izzycar: como apresentar o serviço, como funciona o teu link pessoal e como e quando recebes a tua comissão.',
            'Comece Aqui', 'Como Funciona', 'Cotações &amp; Comissões', 'Deveres &amp; Regras',
            'Texto de Apresentação', 'O valor ronda, em média, os <strong>2.500 €</strong>',
            'Regras Importantes', 'Nunca garantas um preço final', 'Regra de Ouro',
            'https://izzycar.pt/formulario-importacao?angariador=O_TEU_CODIGO',
            'o código fica guardado 30 dias',
            'img/manual/painel.png', 'img/manual/leads.png', 'img/manual/contactos.png', 'img/manual/comissoes.png',
            'Quando é Paga', 'Pagamento efetuado até <strong>48 horas</strong> após a entrega.',
            'Respeitar a confidencialidade', 'Quero Ser Angariador Izzycar',
            'href="' . route('public.angariador.register') . '"',
        ]);
    }

    public function test_angariador_registration_form_keeps_its_contract(): void
    {
        $html = $this->get(route('public.angariador.register'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<title>Candidatura a Angariador - Izzycar</title>', $html);
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertMatchesRegularExpression('/<form method="POST" action="' . preg_quote(route('public.angariador.register.store'), '/') . '" enctype="multipart\/form-data"/', $html);
        $this->assertSeeAll($html, [
            'name="_token"', 'name="company_website"', 'name="_form_started"',
            'Candidatura a Angariador', 'Junte-se ao programa de angariadores Izzycar',
            'Documento de identificação', 'Cartão de cidadão, passaporte ou carta de condução. JPG, PNG ou PDF, até 5 MB cada.',
            'Usamos o documento apenas para confirmar a sua identidade; fica guardado de forma privada e só a administração o consulta.',
            'Enviar Candidatura', 'Ainda não sabe como funciona?',
            'href="' . route('public.angariador.landing') . '"', 'Conheça o programa de angariadores',
        ]);
        foreach (['name', 'last_name', 'email', 'phone', 'location', 'nif', 'iban', 'message', 'documento_frente', 'documento_verso'] as $name) {
            $this->assertStringContainsString('name="' . $name . '"', $html);
        }
        foreach (['name', 'last_name', 'email', 'phone', 'documento_frente', 'documento_verso'] as $name) {
            $this->assertMatchesRegularExpression('/<(input|textarea)[^>]*name="' . $name . '"[^>]*required/', $html, "required em $name");
        }
        $this->assertSame(2, substr_count($html, 'accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"'));
    }

    public function test_angariador_registration_shows_success_errors_and_old_input(): void
    {
        $this->withSession(['success' => 'Candidatura enviada com sucesso! A nossa equipa vai analisar o seu registo e entrará em contacto em breve.'])
            ->get(route('public.angariador.register'))->assertOk()
            ->assertSee('Candidatura enviada com sucesso!');

        $this->from(route('public.angariador.register'))
            ->post(route('public.angariador.register.store'), ['name' => 'Rita', 'email' => 'nao-e-email', '_form_started' => time() - 10])
            ->assertRedirect(route('public.angariador.register'))
            ->assertSessionHasErrors(['last_name', 'email', 'phone', 'documento_frente', 'documento_verso']);

        $this->followingRedirects()
            ->from(route('public.angariador.register'))
            ->post(route('public.angariador.register.store'), ['name' => 'Rita', '_form_started' => time() - 10])
            ->assertOk()
            ->assertSee('Envie a frente do documento de identificação.')
            ->assertSee('value="Rita"', false);
    }

    public function test_newsletter_confirmation_pages(): void
    {
        $client = Client::create(['name' => 'Ana', 'email' => 'ana@example.com', 'is_lead' => false, 'newsletter_consent' => false]);

        $html = $this->get(NewsletterLinks::confirm($client->id))->assertOk()->getContent();
        $this->assertContains('noindex', $this->robots($html));
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSeeAll($html, ['<title>Subscrição confirmada', 'Obrigado! A sua subscrição da newsletter da Izzycar está confirmada.', 'href="' . url('/') . '"', 'Voltar ao site']);

        $html = $this->get(route('newsletter.confirm', $client->id))->assertForbidden()->getContent();
        $this->assertContains('noindex', $this->robots($html));
        $this->assertSeeAll($html, ['Link inválido ou expirado', 'Este link de confirmação não é válido ou já expirou. Volte a subscrever a newsletter no site.']);

        $this->get(route('newsletter.unsubscribe', ['email' => 'ana@example.com']))->assertForbidden()
            ->assertSee('Link inválido')
            ->assertSee('Use o link "Deixar de subscrever" do email mais recente que recebeu');
    }

    public function test_newsletter_unsubscribe_page_redirects_home(): void
    {
        $html = $this->get(NewsletterLinks::unsubscribe('ana@example.com'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSeeAll($html, [
            '<title>Pedido recebido', 'Pedido recebido. Vamos tratar do cancelamento.', 'Vai ser redirecionado para o site em 4 segundos.',
            '<meta http-equiv="refresh" content="4;url=' . url('/') . '">',
            'window.location.href = "' . url('/') . '"',
        ]);
    }

    public function test_coming_soon_page(): void
    {
        $html = $this->get(route('frontend.coming-soon'))->assertOk()->getContent();

        $this->assertSeeAll($html, [
            'Brevemente disponível', 'Estamos a trabalhar para melhorar a sua experiência', 'Em breve teremos novidades',
            'https://www.instagram.com/izzycarpt/', 'https://www.facebook.com/profile.php?id=61572831810539',
        ]);
    }

    // ==========================================================================
    // Novo design (layouts.iz)
    // ==========================================================================

    /** @return array<string, array{0: string, 1: list<string>, 2: string}> página => [html, robots, chrome] */
    private function migratedPages(): array
    {
        $this->proposal();
        $expired = $this->proposal(['proposal_code' => 'EXP99999']);
        $expired->forceFill(['created_at' => now()->subDays(20)])->saveQuietly();
        $converted = $this->converted();
        $converted->statusHistories()->create(['old_status' => null, 'new_status' => 'Iniciada']);
        $client = Client::create(['name' => 'Ana', 'email' => 'ana@example.com', 'is_lead' => false]);

        $pages = [
            'proposta' => [$this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent(), ['noindex, nofollow'], 'full'],
            'expirada' => [$this->get(route('proposals.detail', 'EXP99999'))->assertOk()->getContent(), ['noindex, nofollow'], 'full'],
            'linha do tempo' => [$this->get($converted->fresh()->trackingUrl())->assertOk()->getContent(), ['noindex, nofollow'], 'full'],
            'seja angariador' => [$this->get(route('public.angariador.landing'))->assertOk()->getContent(), [], 'full'],
            'registo' => [$this->get(route('public.angariador.register'))->assertOk()->getContent(), ['index, follow'], 'bare'],
            'newsletter confirmada' => [$this->get(NewsletterLinks::confirm($client->id))->assertOk()->getContent(), ['noindex'], 'bare'],
            'newsletter inválida' => [$this->get(route('newsletter.confirm', $client->id))->assertForbidden()->getContent(), ['noindex'], 'bare'],
            'newsletter cancelada' => [$this->get(NewsletterLinks::unsubscribe('ana@example.com'))->assertOk()->getContent(), ['index, follow'], 'bare'],
            'brevemente' => [$this->get(route('frontend.coming-soon'))->assertOk()->getContent(), ['index, follow'], 'bare'],
        ];
        $pages['manual'] = [$this->actingAs($this->backofficeUser('admin'))->get(route('public.manual.angariador'))->assertOk()->getContent(), ['noindex, follow'], 'full'];

        return $pages;
    }

    public function test_migrated_pages_use_the_iz_layout_and_keep_their_robots(): void
    {
        foreach ($this->migratedPages() as $page => [$html, $robots, $chrome]) {
            $this->assertStringContainsString('data-layout="iz"', $html, $page);
            $this->assertStringContainsString('data-chrome="' . $chrome . '"', $html, $page);
            $this->assertStringContainsString('<html lang="pt-PT">', $html, $page);
            $this->assertStringContainsString('css/izzy.css', $html, $page);
            $this->assertSame(1, substr_count($html, '<h1'), "Um só h1: $page");
            foreach (['css/bootstrap.min.css', 'cdn.jsdelivr.net', 'fonts.googleapis.com', 'font-awesome', 'jquery'] as $legacy) {
                $this->assertStringNotContainsString($legacy, $html, "$page carrega $legacy");
            }
            $this->assertSame($robots, $this->robots($html), "robots: $page");
            $this->assertSame(1, substr_count($html, '<title>'), "Um só title: $page");
            $this->assertMatchesRegularExpression('/^<!doctype html>/i', ltrim($html), "Nada antes do doctype: $page");
        }
    }

    public function test_bare_chrome_hides_header_footer_and_fab_but_keeps_consent(): void
    {
        foreach ($this->migratedPages() as $page => [$html, , $chrome]) {
            if ($chrome === 'bare') {
                $this->assertStringNotContainsString('id="iz-header"', $html, $page);
                $this->assertStringNotContainsString('id="iz-menu"', $html, $page);
                $this->assertStringNotContainsString('class="iz-footer', $html, $page);
                $this->assertStringNotContainsString('class="iz-fab', $html, $page);
                $this->assertStringContainsString('id="cookieModal"', $html, $page);
                $this->assertStringContainsString('class="iz-page-bare__brand" href="' . url('/') . '"', $html, $page);
            } else {
                $this->assertStringContainsString('id="iz-header"', $html, $page);
            }
        }
    }

    public function test_proposal_page_keeps_no_footer_and_does_not_clash_with_the_design_system(): void
    {
        $this->proposal();

        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();

        $this->assertStringNotContainsString('class="iz-footer', $html);
        // Sem CSS/JS próprio na página: só o design system (izzy.css) e public/js/izzy-quote.js.
        $this->assertStringNotContainsString('izp-', $html);
        $this->assertStringNotContainsString('<style', $html);
        $this->assertDoesNotMatchRegularExpression('/--iz-[a-z-]+\s*:/', $html);
        $this->assertDoesNotMatchRegularExpression('/\bonclick=/', $html);
        $main = \Illuminate\Support\Str::between($html, '<main id="conteudo"', '</main>');
        $this->assertStringContainsString('class="iz-section iz-section--soft iz-quote-hero"', $main);
        $this->assertStringContainsString('js/izzy-quote.js', $html);
        // Não reutiliza as classes dos testemunhos da home (.iz-quote, .iz-quotes).
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*\biz-quotes?\b(?!-)/', $html);
        // OG globais que o layout antigo dava (pré-visualização do link no WhatsApp).
        $this->assertSeeAll($html, [
            '<meta property="og:site_name" content="Izzycar">', '<meta property="og:locale" content="pt_PT">',
            '<meta property="og:type" content="website">', '<meta property="og:image:width" content="1200">',
            '<meta property="og:image:height" content="630">',
        ]);
    }

    public function test_expired_and_timeline_pages_use_the_design_system(): void
    {
        $proposal = $this->proposal(['images' => 'proposals/bmw.jpg']);
        $converted = $this->converted(['proposal_id' => $proposal->id]);
        $converted->statusHistories()->create(['old_status' => null, 'new_status' => 'Iniciada']);
        $converted->statusHistories()->create(['old_status' => 'Iniciada', 'new_status' => 'Transporte']);

        $html = $this->get($converted->fresh()->trackingUrl())->assertOk()->getContent();
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertMatchesRegularExpression('/<li[^>]*id="last-active-step"[^>]*aria-current="step"/', $html);
        $this->assertStringContainsString('src="' . asset('storage/proposals/bmw.jpg') . '"', $html);
        $this->assertStringNotContainsString('class="row', $html);

        $cancelled = $this->converted(['status' => 'Cancelado']);
        $html = $this->get($cancelled->fresh()->trackingUrl())->assertOk()->getContent();
        $this->assertStringContainsString('href="tel:+351928459346"', $html);
        $this->assertStringContainsString('href="mailto:geral@izzycar.pt"', $html);
        $this->assertStringNotContainsString('+351123456789', $html);
        $this->assertStringNotContainsString('info@izzycar.pt', $html);

        $proposal->forceFill(['created_at' => now()->subDays(20)])->saveQuietly();
        $html = $this->get(route('proposals.detail', 'BIC12345'))->assertOk()->getContent();
        $this->assertStringContainsString('class="iz-btn iz-btn--primary"', $html);
        $this->assertStringNotContainsString('bi bi-', $html);
    }

    public function test_angariador_pages_use_the_design_system(): void
    {
        $html = $this->get(route('public.angariador.landing'))->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="' . route('public.angariador.landing') . '">', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertMatchesRegularExpression('/<h1[^>]*>Torna-te Angariador Izzycar<\/h1>/', $html);
        $this->assertStringNotContainsString('bi bi-', $html);
        $this->assertStringNotContainsString('class="al-', $html);

        $html = $this->actingAs($this->backofficeUser('admin'))->get(route('public.manual.angariador'))->assertOk()->getContent();
        $this->assertStringNotContainsString('material-symbols-outlined', $html);
        $this->assertSame(4, substr_count($html, '<summary'));
        $this->assertMatchesRegularExpression('/<summary[^>]*>\s*<h2/', $html);
    }

    public function test_angariador_registration_uses_accessible_fields(): void
    {
        $html = $this->get(route('public.angariador.register'))->assertOk()->getContent();

        foreach (['name', 'last_name', 'email', 'phone', 'location', 'nif', 'iban', 'message', 'documento_frente', 'documento_verso'] as $name) {
            $this->assertMatchesRegularExpression('/<label for="' . $name . '"/', $html, "label de $name");
            $this->assertMatchesRegularExpression('/id="' . $name . '"/', $html, "id de $name");
        }
        $this->assertStringContainsString(__('forms.required_note'), $html);
        $this->assertStringContainsString('class="iz-input"', $html);
        $this->assertStringNotContainsString('form-control', $html);

        $html = $this->followingRedirects()
            ->from(route('public.angariador.register'))
            ->post(route('public.angariador.register.store'), ['name' => 'Rita', '_form_started' => time() - 10])
            ->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="last_name"[^>]*aria-invalid="true"/', $html);
        $this->assertMatchesRegularExpression('/id="documento_frente-error"[^>]*>Envie a frente do documento de identificação\./', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_coming_soon_has_one_h1_and_no_tracking_before_consent(): void
    {
        $html = $this->get(route('frontend.coming-soon'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<h1[^>]*>Brevemente disponível<\/h1>/', $html);
        $this->assertStringNotContainsString('<script async src="https://www.googletagmanager.com', $html);
        // Hotjar só no carregador que espera pelo consentimento (partials/iz/analytics).
        $this->assertSame(1, substr_count($html, 'static.hotjar.com'));
        $this->assertStringContainsString('href="tel:+351928459346"', $html);
        $this->assertStringContainsString('href="mailto:geral@izzycar.pt"', $html);
    }

    public function test_new_copy_lives_in_lang_pages(): void
    {
        $this->assertIsArray(trans('pages'));
        $this->assertNotSame('pages.timeline.progress', __('pages.timeline.progress'));
    }
}
