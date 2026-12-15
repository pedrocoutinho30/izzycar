<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\FormProposal;
use App\Models\ModelCar;
use App\Models\Page;
use App\Models\PageContent;
use App\Models\PageType;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Página de serviço de importação e formulário em etapas (layouts.iz). */
class IzImportPageTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    /**
     * Chaves do validate() de ImportController::submitFormImport, copiadas à letra.
     * O teste test_validated_keys_list_matches_the_controller garante que não diverge.
     */
    private const VALIDATED = [
        'name', 'phone', 'email', 'source', 'message', 'buyer_type', 'payment_type',
        'estimated_purchase_date', 'data_processing_consent', 'newsletter_consent', 'angariador',
        'ad_option', 'ad_links', 'retoma_option', 'retoma_brand', 'retoma_model', 'retoma_year',
        'retoma_km', 'retoma_fuel', 'retoma_info', 'retoma_photos', 'retoma_photos.*',
        'brand', 'model', 'submodel', 'fuel', 'year_min', 'km_max', 'color', 'budget', 'gearbox', 'extras',
    ];

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Notification::fake();

        foreach (['phone' => '+351 928 459 346', 'email' => 'geral@exemplo.pt', 'address' => 'Porto', 'facebook' => 'x', 'insta' => 'x'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }

        $bmw = Brand::create(['name' => 'BMW']);
        ModelCar::create(['name' => 'i4', 'brand_id' => $bmw->id]);
        ModelCar::create(['name' => 'Série 3', 'brand_id' => $bmw->id]);
        $audi = Brand::create(['name' => 'Audi']);
        ModelCar::create(['name' => 'A3', 'brand_id' => $audi->id]);

        $type = PageType::create(['name' => 'Serviço']);
        $this->page = Page::create(['title' => 'Importações', 'slug' => 'importacoes', 'page_type_id' => $type->id]);
    }

    /** Página "filha" com campos (é assim que o CMS guarda listas: ids de páginas num campo JSON). */
    private function child(array $fields): int
    {
        $p = Page::create(['title' => $fields['title'] ?? $fields['question'] ?? 'x', 'slug' => uniqid('c'), 'page_type_id' => $this->page->page_type_id]);
        foreach ($fields as $name => $value) {
            PageContent::create(['page_id' => $p->id, 'field_name' => $name, 'field_value' => $value]);
        }

        return $p->id;
    }

    private function fillCms(): void
    {
        $steps = [$this->child(['title' => 'Escolha da viatura', 'content' => '<p>Ajudamos a escolher.</p>']), $this->child(['title' => 'Transporte seguro', 'content' => '<p>Trazemos até si.</p>'])];
        $why = [$this->child(['title' => 'Poupança real', 'content' => '<p>Mais escolha.</p>'])];
        $faq = [$this->child(['question' => 'Quanto tempo demora?', 'answer' => '<p>Depende do <strong>país</strong>.</p>', 'order' => '2']), $this->child(['question' => 'Posso financiar?', 'answer' => '<p>Sim.</p>', 'order' => '1'])];
        $costs = [$this->child(['title' => 'Valor do Transporte', 'content' => '<p>Transporte até Portugal.</p>']), $this->child(['title' => 'Imposto Único de Circulação (IUC)', 'content' => '<p>Pago anualmente.</p>']), $this->child(['title' => 'Imposto Sobre Veículos (ISV)', 'content' => '<p>Calculado pela AT.</p>'])];

        foreach ([
            'title' => 'Importe o seu carro da Europa',
            'subtitle' => 'Tratamos de todo o processo por si.',
            'description' => '<p>Descrição do <em>processo</em> de importação.</p>',
            'process_import' => json_encode($steps),
            'why_import' => json_encode($why),
            'enum_faq' => json_encode($faq),
            'import_cost' => json_encode($costs),
        ] as $name => $value) {
            PageContent::create(['page_id' => $this->page->id, 'field_name' => $name, 'field_value' => $value]);
        }

        $this->page->seo()->create(['title' => 'Importação automóvel', 'meta_description' => 'Importamos o seu carro.', 'meta_keywords' => 'importar carro']);
    }

    private function formHtml(string $html): string
    {
        $this->assertMatchesRegularExpression('#<form[^>]*action="'.preg_quote(route('frontend.import-submit'), '#').'"[^>]*>#', $html);
        preg_match('#<form[^>]*action="'.preg_quote(route('frontend.import-submit'), '#').'"[^>]*>.*?</form>#s', $html, $m);

        return $m[0];
    }

    private function payload(array $o = []): array
    {
        return $o + [
            'name' => 'Maria Silva', 'phone' => '912 345 678', 'email' => 'maria@example.com',
            '_form_started' => time() - 10, 'buyer_type' => 'particular', 'payment_type' => 'financiamento',
            'estimated_purchase_date' => 'imediato', 'data_processing_consent' => '1', 'brand' => 'BMW', 'model' => 'i4',
        ];
    }

    /** O HTML de um painel <fieldset data-step="N">. */
    private function panel(string $html, int $n): string
    {
        $this->assertSame(1, preg_match('#<fieldset[^>]*data-step="'.$n.'"[^>]*>.*?</fieldset>\s*(?=<fieldset[^>]*data-step=|<div class="iz-steps__nav")#s', $html, $m), "Painel $n em falta");

        return $m[0];
    }

    private function panelTag(string $html, int $n): string
    {
        preg_match('#<fieldset[^>]*data-step="'.$n.'"[^>]*>#', $html, $m);

        return $m[0] ?? '';
    }

    // ── Página de importação ──────────────────────────────────────────

    public function test_import_page_uses_the_new_layout_with_cms_content_in_the_service_structure(): void
    {
        $this->fillCms();
        $html = $this->get(route('frontend.import'))->assertOk()->getContent();

        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertStringNotContainsString('js/jquery.min.js', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*Importe o seu carro da Europa\s*</h1>#', $html);
        $this->assertStringContainsString('Tratamos de todo o processo por si.', $html);
        $this->assertStringContainsString('Descrição do <em>processo</em> de importação.', $html);

        // Estrutura: para quem é → o que inclui → passos → FAQ → CTA
        $order = [__('import.page.for_whom.title'), __('import.page.includes.title'), 'Escolha da viatura', 'Quanto tempo demora?', __('import.page.cta.title')];
        $main = substr($html, strpos($html, '<main'));
        $pos = array_map(fn ($t) => strpos($main, e($t)), $order);
        $this->assertNotContains(false, $pos);
        $sorted = $pos;
        sort($sorted);
        $this->assertSame($sorted, $pos);
        $this->assertStringContainsString('class="iz-service', $html);

        // Passos, vantagens e custos do CMS
        $this->assertStringContainsString('Transporte seguro', $html);
        $this->assertStringContainsString('Poupança real', $html);
        $this->assertStringContainsString('Valor do Transporte', $html);
        $this->assertStringContainsString(e(__('import.page.costs.labels.included')), $html);
        $this->assertStringContainsString(e(__('import.page.costs.labels.authorities')), $html);

        // FAQ do CMS em <details>, por ordem, com HTML da resposta
        $this->assertMatchesRegularExpression('#<details class="iz-faq__item"[^>]*>\s*<summary[^>]*><span>Posso financiar\?</span>#', $html);
        $this->assertLessThan(strpos($html, 'Quanto tempo demora?'), strpos($html, 'Posso financiar?'));
        $this->assertStringContainsString('Depende do <strong>país</strong>.', $html);

        // CTAs: formulário e simulador; sem o modal antigo
        $this->assertStringContainsString('href="'.route('frontend.form-import').'"', $html);
        $this->assertStringContainsString('href="'.route('frontend.cost-simulator').'"', $html);
        $this->assertStringNotContainsString('formPropostaModal', $html);
        $this->assertStringNotContainsString('swiper', $html);
    }

    public function test_import_page_does_not_list_the_iuc_cost(): void
    {
        $this->fillCms();
        $html = $this->get(route('frontend.import'))->assertOk()->getContent();

        $this->assertStringContainsString('Valor do Transporte', $html);
        $this->assertStringContainsString('Imposto Sobre Veículos (ISV)', $html);
        $this->assertStringNotContainsString('Imposto Único de Circulação', $html);
    }

    public function test_import_page_keeps_seo_and_structured_data(): void
    {
        $this->fillCms();
        $html = $this->get(route('frontend.import'))->assertOk()->getContent();

        $this->assertStringContainsString('<title>Importação automóvel'.e(__('seo.title_suffix')).'</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Importamos o seu carro.">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.import').'">', $html);
        $this->assertStringContainsString('<meta name="keywords" content="importar carro">', $html);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $types = [];
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'JSON-LD inválido: '.$json);
            $types[$data['@type']] = $data;
        }
        foreach (['Service', 'BreadcrumbList', 'HowTo', 'FAQPage', 'AutoDealer'] as $type) {
            $this->assertArrayHasKey($type, $types);
        }
        $this->assertSame('Importação Automóvel Chave na Mão', $types['Service']['name']);
        $this->assertSame('Escolha da viatura', $types['HowTo']['step'][0]['name']);
        $this->assertSame('Ajudamos a escolher.', $types['HowTo']['step'][0]['text']);
        $this->assertSame('Posso financiar?', $types['FAQPage']['mainEntity'][0]['name']);
        $this->assertSame('Depende do país.', $types['FAQPage']['mainEntity'][1]['acceptedAnswer']['text']);
    }

    public function test_import_page_renders_without_optional_cms_content(): void
    {
        PageContent::create(['page_id' => $this->page->id, 'field_name' => 'title', 'field_value' => 'Importação']);

        $html = $this->get(route('frontend.import'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        // Sem FAQ no CMS: FAQ de lang/pt/faq.php; sem passos: os passos gerais do site
        $this->assertStringContainsString(e(__('faq.import.0.q')), $html);
        $this->assertStringContainsString(e(__('home.steps.items.1.title')), $html);
        $this->assertStringNotContainsString('"@type":"HowTo"', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
    }

    // ── Formulário em etapas ──────────────────────────────────────────

    public function test_validated_keys_list_matches_the_controller(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/Frontend/ImportController.php'));
        preg_match('#\$request->validate\(\[(.*?)\n        \]\);#s', $src, $block);
        preg_match_all("#^\s*'([a-z_\.\*]+)'\s*=>#m", $block[1], $keys);

        $this->assertEqualsCanonicalizing(self::VALIDATED, $keys[1]);
    }

    public function test_form_posts_to_the_import_route_with_every_validated_field(): void
    {
        $form = $this->formHtml($this->get(route('frontend.form-import'))->assertOk()->getContent());

        $this->assertMatchesRegularExpression('#<form[^>]*method="post"#i', $form);
        $this->assertStringContainsString('enctype="multipart/form-data"', $form);
        foreach (self::VALIDATED as $key) {
            $name = str_ends_with($key, '.*') ? substr($key, 0, -2).'[]' : $key;
            $name = $name === 'retoma_photos' ? 'retoma_photos[]' : $name;
            $this->assertStringContainsString('name="'.$name.'"', $form, "Campo $name em falta");
        }
        // Honeypot e CSRF como hoje
        $this->assertStringContainsString('name="_token"', $form);
        $this->assertStringContainsString('name="company_website"', $form);
        $this->assertStringContainsString('name="_form_started"', $form);
        $this->assertMatchesRegularExpression('#<input type="hidden" name="angariador"#', $form);
        // Valores aceites pelo controller
        foreach (['particular', 'empresa', 'pronto_pagamento', 'financiamento', 'imediato', '1_3_meses', '3_6_meses', 'pesquisar', 'sim', 'nao_sei', 'nao_nao', 'nao', 'indiferente', 'automatica', 'manual', '+200000'] as $v) {
            $this->assertStringContainsString('value="'.$v.'"', $form);
        }
        $this->assertStringContainsString('Particular ou Empresa', $form);
    }

    public function test_form_has_four_steps_all_visible_without_js(): void
    {
        $html = $this->get(route('frontend.form-import'))->assertOk()->getContent();
        $form = $this->formHtml($html);

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('data-steps', $form);
        foreach ([1 => ['name', 'phone', 'email', 'buyer_type'], 2 => ['ad_option', 'ad_links', 'brand', 'model', 'retoma_option', 'retoma_brand'], 3 => ['payment_type', 'estimated_purchase_date'], 4 => ['message', 'data_processing_consent', 'newsletter_consent']] as $n => $names) {
            $tag = $this->panelTag($form, $n);
            $this->assertNotSame('', $tag, "Passo $n em falta");
            $this->assertStringNotContainsString('hidden', $tag);
            $this->assertStringNotContainsString('data-has-error', $tag);
            $panel = $this->panel($form, $n);
            foreach ($names as $name) {
                $this->assertStringContainsString('name="'.$name.'"', $panel, "$name devia estar no passo $n");
            }
        }
        $this->assertSame(4, preg_match_all('#<fieldset[^>]*data-step="\d"#', $form));

        // Blocos condicionais visíveis sem JS e modelo escolhível sem JS (optgroups por marca)
        $this->assertDoesNotMatchRegularExpression('#data-show-when[^>]*hidden#', $form);
        $this->assertStringNotContainsString('style="display:none"', $form);
        $this->assertMatchesRegularExpression('#<select name="model"(?![^>]*disabled)[^>]*>#', $form);
        $this->assertMatchesRegularExpression('#<optgroup label="BMW">(?:\s*<option value="[^"]+"\s*>[^<]+</option>)*\s*<option value="i4"\s*>i4</option>#', $form);
        $this->assertStringNotContainsString('window.brands', $html);

        // JS próprio, com defer; o envio continua a ser AJAX como antes
        $this->assertMatchesRegularExpression('#<script src="[^"]*js/izzy-import-form\.js\?v=\d*" defer></script>#', $html);
        $js = file_get_contents(public_path('js/izzy-import-form.js'));
        foreach (["'Accept'", 'application/json', 'X-CSRF-TOKEN', 'angariador_ref', 'retoma_photos[]', 'data-steps-prev'] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
    }

    public function test_valid_post_behaves_as_before(): void
    {
        Mail::fake();

        $this->postJson(route('frontend.import-submit'), $this->payload())
            ->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame(1, FormProposal::where('email', 'maria@example.com')->count());

        // Envio nativo (sem JS): mesma resposta e mesmo registo
        $this->post(route('frontend.import-submit'), $this->payload(['email' => 'rui@example.com', 'phone' => '913 456 789']))
            ->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame(2, FormProposal::count());
    }

    public function test_invalid_post_without_phone_returns_to_step_one_with_the_error(): void
    {
        Mail::fake();
        $payload = $this->payload();
        unset($payload['phone']);

        $this->from(route('frontend.form-import'))->post(route('frontend.import-submit'), $payload)
            ->assertRedirect(route('frontend.form-import'))
            ->assertSessionHasErrors('phone');
        $this->assertSame(0, FormProposal::count());

        $html = $this->get(route('frontend.form-import'))->assertOk()->getContent();
        $form = $this->formHtml($html);

        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 1));
        foreach ([2, 3, 4] as $n) {
            $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, $n));
        }
        $this->assertMatchesRegularExpression('#<input type="tel" name="phone" id="phone"[^>]*aria-invalid="true"[^>]*aria-describedby="[^"]*phone-error#', $form);
        $this->assertMatchesRegularExpression('#<p class="iz-field__error" id="phone-error">[^<]+</p>#', $form);
        $this->assertStringContainsString('value="Maria Silva"', $form);
        $this->assertStringContainsString('value="maria@example.com"', $form);
        $this->assertMatchesRegularExpression('#<option value="financiamento" selected#', $form);
    }

    public function test_error_on_a_later_step_marks_that_step(): void
    {
        Mail::fake();
        $payload = $this->payload(['estimated_purchase_date' => 'amanha']);
        unset($payload['data_processing_consent']);

        $this->from(route('frontend.form-import'))->post(route('frontend.import-submit'), $payload)
            ->assertSessionHasErrors(['estimated_purchase_date', 'data_processing_consent']);

        $form = $this->formHtml($this->get(route('frontend.form-import'))->getContent());

        $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, 1));
        $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, 2));
        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 3));
        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 4));
        $this->assertMatchesRegularExpression('#name="estimated_purchase_date"[^>]*aria-invalid="true"#', $form);
        // Mensagens legíveis em PT (sem chaves cruas "validation.*")
        $this->assertStringContainsString('Tem de aceitar o tratamento dos dados pessoais.', $form);
        $this->assertStringContainsString('Escolha uma opção válida para prazo estimado de compra.', $form);
        $this->assertStringNotContainsString('validation.', $form);
        // O consentimento não aceite volta desmarcado e com o erro associado
        $this->assertMatchesRegularExpression('#<input type="checkbox" name="data_processing_consent" id="data_processing_consent" value="1"(?![^>]*checked)[^>]*aria-invalid="true"[^>]*aria-describedby="data_processing_consent-error"#', $form);
        $this->assertStringContainsString('value="Maria Silva"', $form);
    }

    public function test_error_on_retoma_fields_marks_step_two(): void
    {
        Mail::fake();
        $this->from(route('frontend.form-import'))->post(route('frontend.import-submit'), $this->payload(['retoma_option' => 'sim']))
            ->assertSessionHasErrors('retoma_brand');

        $form = $this->formHtml($this->get(route('frontend.form-import'))->getContent());

        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 2));
        $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, 1));
        $this->assertMatchesRegularExpression('#<option value="sim" selected#', $this->panel($form, 2));
    }
}
