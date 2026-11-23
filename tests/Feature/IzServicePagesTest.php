<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Client;
use App\Models\ConsignmentEvaluation;
use App\Models\ModelCar;
use App\Models\Page;
use App\Models\PageContent;
use App\Models\PageType;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Consignação (página + avaliação), retomas e venda no layout novo (x-iz.service-page, x-iz.form-steps). */
class IzServicePagesTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    /** Chaves do validate() de ConsignmentController::submitEvaluation, copiadas à letra. */
    private const CONSIGNMENT_VALIDATED = [
        'brand', 'model', 'version', 'year', 'kilometers', 'plate', 'fuel', 'gearbox', 'power', 'displacement',
        'color', 'condition', 'description', 'has_service_book', 'has_2nd_key', 'has_iuc', 'has_inspection',
        'name', 'phone', 'email', 'location', 'price_expectation', 'privacy_consent',
    ];

    /** Chaves do validate() de TradeInController::submitTradeInForm, copiadas à letra. */
    private const TRADE_IN_VALIDATED = [
        'name', 'phone', 'email', 'brand', 'model', 'submodel', 'year', 'fuel', 'body_type', 'km', 'extras',
        'sale_type', 'message',
    ];

    private PageType $type;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('local');

        foreach (['phone' => '+351 928 459 346', 'email' => 'geral@exemplo.pt', 'address' => 'Porto', 'facebook' => 'x', 'insta' => 'x'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }

        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });

        $this->type = PageType::create(['name' => 'Serviço']);
    }

    private function cmsPage(string $slug, array $fields, ?array $seo = null): Page
    {
        $page = Page::create(['title' => $slug, 'slug' => $slug, 'page_type_id' => $this->type->id]);
        foreach ($fields as $name => $value) {
            PageContent::create(['page_id' => $page->id, 'field_name' => $name, 'field_value' => $value]);
        }
        if ($seo) {
            $page->seo()->create($seo);
        }

        return $page;
    }

    /** Lista do CMS: ids de páginas "filhas" num campo JSON. */
    private function cmsSteps(array $steps): string
    {
        $ids = [];
        foreach ($steps as [$title, $text]) {
            $p = Page::create(['title' => $title, 'slug' => uniqid('s'), 'page_type_id' => $this->type->id]);
            PageContent::create(['page_id' => $p->id, 'field_name' => 'title', 'field_value' => $title]);
            PageContent::create(['page_id' => $p->id, 'field_name' => 'content', 'field_value' => $text]);
            $ids[] = $p->id;
        }

        return json_encode($ids);
    }

    private function form(string $html, string $route): string
    {
        $action = preg_quote(route($route), '#');
        $this->assertMatchesRegularExpression('#<form[^>]*action="'.$action.'"[^>]*>#', $html, "Formulário para $route em falta");
        preg_match('#<form[^>]*action="'.$action.'"[^>]*>.*?</form>#s', $html, $m);

        return $m[0];
    }

    private function panelTag(string $form, int $n): string
    {
        preg_match('#<fieldset[^>]*data-step="'.$n.'"[^>]*>#', $form, $m);

        return $m[0] ?? '';
    }

    private function panel(string $form, int $n): string
    {
        $this->assertSame(1, preg_match('#<fieldset[^>]*data-step="'.$n.'"[^>]*>.*?</fieldset>\s*(?=<fieldset[^>]*data-step=|<div class="iz-steps__nav")#s', $form, $m), "Painel $n em falta");

        return $m[0];
    }

    /** Chaves do primeiro $request->validate([...]) do método indicado. */
    private function validatedKeys(string $file, string $method): array
    {
        $src = file_get_contents(app_path('Http/Controllers/Frontend/'.$file));
        $body = substr($src, strpos($src, 'function '.$method.'('));
        preg_match('#\$request->validate\(\[(.*?)\n        \]\);#s', $body, $block);
        preg_match_all("#^\s*'([a-z0-9_\.\*]+)'\s*=>#m", $block[1], $keys);

        return $keys[1];
    }

    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $types = [];
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'JSON-LD inválido: '.$json);
            $types[$data['@type']] = $data;
        }

        return $types;
    }

    private function assertNewLayoutWithOneH1(string $html): void
    {
        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertStringNotContainsString('js/jquery.min.js', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringNotContainsString('<style>', $html);
    }

    private function assertStepsVisibleWithoutJs(string $form, array $stepNames): void
    {
        $this->assertStringContainsString('data-steps', $form);
        $this->assertSame(count($stepNames), preg_match_all('#<fieldset[^>]*data-step="\d"#', $form));
        foreach ($stepNames as $n => $names) {
            $tag = $this->panelTag($form, $n);
            $this->assertNotSame('', $tag, "Passo $n em falta");
            $this->assertStringNotContainsString('hidden', $tag);
            $this->assertStringNotContainsString('data-has-error', $tag);
            $panel = $this->panel($form, $n);
            foreach ($names as $name) {
                $this->assertStringContainsString('name="'.$name.'"', $panel, "$name devia estar no passo $n");
            }
        }
        $this->assertStringNotContainsString('style="display:none"', $form);
        $this->assertStringNotContainsString('novalidate', $form);
    }

    // ── /consignacao ──────────────────────────────────────────────────

    public function test_consignment_page_uses_the_service_structure_with_cms_subtitle(): void
    {
        $this->cmsPage('consignacao-automovel', ['subtitle' => 'Vendemos o seu carro por si.'], ['title' => 'Consignação automóvel', 'meta_description' => 'Venda o seu carro à consignação.']);

        $html = $this->get(route('frontend.consignment'))->assertOk()->getContent();

        $this->assertNewLayoutWithOneH1($html);
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*'.preg_quote(e(__('consignment.page.title')), '#').'\s*</h1>#', $html);
        $this->assertStringContainsString('Vendemos o seu carro por si.', $html);
        $this->assertStringContainsString('class="iz-service', $html);

        // Para quem é → o que inclui → passos → custo → FAQ → CTA
        $main = substr($html, strpos($html, '<main'));
        $order = [__('consignment.page.for_whom.title'), __('consignment.page.includes.title'), __('consignment.page.steps.items.0.title'), __('consignment.page.cost.title'), __('consignment.page.faq.items.0.q'), __('consignment.page.cta.title')];
        $pos = array_map(fn ($t) => strpos($main, e($t)), $order);
        $this->assertNotContains(false, $pos);
        $sorted = $pos;
        sort($sorted);
        $this->assertSame($sorted, $pos);

        // CTAs para a avaliação; WhatsApp com o telefone das definições (não o número de exemplo antigo)
        $this->assertStringContainsString('href="'.route('consignment.evaluation').'"', $html);
        $this->assertStringContainsString('https://wa.me/351928459346', $html);
        $this->assertStringNotContainsString('351910000000', $html);

        // SEO e dados estruturados
        $this->assertStringContainsString('<title>Consignação automóvel | '.e(__('seo.title_suffix')).'</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.consignment').'">', $html);
        $types = $this->jsonLd($html);
        $this->assertSame('Venda de Automóvel em Consignação', $types['Service']['name']);
        $this->assertSame(route('frontend.consignment'), $types['Service']['url']);
        $this->assertSame(__('consignment.page.faq.items.0.q'), $types['FAQPage']['mainEntity'][0]['name']);
        $this->assertSame(__('consignment.page.faq.items.0.a'), $types['FAQPage']['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function test_consignment_page_renders_without_cms_subtitle(): void
    {
        $this->cmsPage('consignacao-automovel', []);

        $html = $this->get(route('frontend.consignment'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
    }

    // ── /consignacao/avaliacao ────────────────────────────────────────

    public function test_consignment_validated_keys_list_matches_the_controller(): void
    {
        $this->assertEqualsCanonicalizing(self::CONSIGNMENT_VALIDATED, $this->validatedKeys('ConsignmentController.php', 'submitEvaluation'));
    }

    public function test_consignment_form_posts_every_field_in_four_steps_visible_without_js(): void
    {
        $html = $this->get(route('consignment.evaluation'))->assertOk()->getContent();
        $this->assertNewLayoutWithOneH1($html);
        $form = $this->form($html, 'consignment.evaluation.submit');

        $this->assertMatchesRegularExpression('#<form[^>]*method="post"#i', $form);
        $this->assertStringContainsString('enctype="multipart/form-data"', $form);
        foreach ([...self::CONSIGNMENT_VALIDATED, 'photos[]', 'newsletter_consent', '_token', 'company_website', '_form_started'] as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $form, "Campo $name em falta");
        }
        foreach (['Gasolina', 'Diesel', 'Híbrido Plug-in Gasolina', 'Elétrico', 'GPL', 'Manual', 'Automática', 'Semi-automática', 'Excelente', 'Bom', 'Razoável', 'Para reparação'] as $v) {
            $this->assertStringContainsString('value="'.$v.'"', $form);
        }
        $this->assertStringContainsString('value="'.date('Y').'"', $form);
        $this->assertStringContainsString('value="1990"', $form);
        $this->assertMatchesRegularExpression('#<input type="file" name="photos\[\]"[^>]*multiple#', $form);

        $this->assertStepsVisibleWithoutJs($form, [
            1 => ['brand', 'model', 'version', 'year', 'kilometers', 'plate', 'fuel', 'gearbox', 'power', 'displacement', 'color'],
            2 => ['condition', 'description', 'has_service_book', 'has_2nd_key', 'has_iuc', 'has_inspection'],
            3 => ['photos[]'],
            4 => ['name', 'phone', 'email', 'location', 'price_expectation', 'privacy_consent', 'newsletter_consent'],
        ]);

        // SEO como antes; JS partilhado com o formulário de importação (envio AJAX)
        $this->assertStringContainsString('<title>Avaliar o meu carro para Consignação | Izzycar</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('consignment.evaluation').'">', $html);
        $this->assertMatchesRegularExpression('#<script src="[^"]*js/izzy-import-form\.js\?v=\d*" defer></script>#', $html);
        $this->assertStringContainsString('data-iz-form', $form);
    }

    public function test_invalid_consignment_post_keeps_old_input_and_marks_the_field_and_step(): void
    {
        Mail::fake();

        $this->from(route('consignment.evaluation'))->post(route('consignment.evaluation.submit'), [
            'brand' => 'Opel', 'model' => 'Astra', 'year' => 2020, 'kilometers' => 1000, 'fuel' => 'Gasolina',
            'gearbox' => 'Manual', 'condition' => 'Bom', 'name' => 'Rita Sousa', 'phone' => '910000000',
            'email' => 'rita@example.com', '_form_started' => time() - 10,
        ])->assertRedirect(route('consignment.evaluation'))->assertSessionHasErrors(['plate', 'privacy_consent']);
        $this->assertSame(0, ConsignmentEvaluation::count());

        $form = $this->form($this->get(route('consignment.evaluation'))->assertOk()->getContent(), 'consignment.evaluation.submit');

        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 1));
        $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, 2));
        $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, 3));
        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 4));
        $this->assertMatchesRegularExpression('#<input type="text" name="plate" id="plate"[^>]*aria-invalid="true"[^>]*aria-describedby="[^"]*plate-error#', $form);
        $this->assertMatchesRegularExpression('#<p class="iz-field__error" id="plate-error">[^<]+</p>#', $form);
        $this->assertMatchesRegularExpression('#name="privacy_consent"[^>]*aria-invalid="true"[^>]*aria-describedby="privacy_consent-error"#', $form);
        $this->assertStringContainsString('Tem de aceitar o tratamento dos dados pessoais.', $form);
        $this->assertStringNotContainsString('validation.', $form);
        $this->assertStringContainsString('value="Rita Sousa"', $form);
        $this->assertStringContainsString('value="Astra"', $form);
        $this->assertMatchesRegularExpression('#<option value="2020" selected#', $form);
        $this->assertMatchesRegularExpression('#<input type="radio" name="condition"[^>]*value="Bom"[^>]*checked#', $form);
    }

    public function test_valid_consignment_post_behaves_as_before(): void
    {
        Mail::fake();

        $this->postJson(route('consignment.evaluation.submit'), [
            'brand' => 'Opel', 'model' => 'Astra', 'year' => 2020, 'kilometers' => 1000, 'plate' => 'AA-00-BB',
            'fuel' => 'Gasolina', 'gearbox' => 'Manual', 'condition' => 'Bom', 'name' => 'Rita Sousa', 'phone' => '910000000',
            'email' => 'rita@example.com', 'privacy_consent' => '1', 'has_iuc' => '1', '_form_started' => time() - 10,
        ])->assertOk()->assertJsonPath('status', 'success');

        $this->assertTrue(ConsignmentEvaluation::where('plate', 'AA-00-BB')->where('has_iuc', true)->exists());
    }

    // ── /retomas ──────────────────────────────────────────────────────

    public function test_trade_in_validated_keys_list_matches_the_controller(): void
    {
        $this->assertEqualsCanonicalizing(self::TRADE_IN_VALIDATED, $this->validatedKeys('TradeInController.php', 'submitTradeInForm'));
    }

    public function test_trade_in_page_renders_with_the_controller_fallback_and_the_form(): void
    {
        $bmw = Brand::create(['name' => 'BMW']);
        ModelCar::create(['name' => 'i4', 'brand_id' => $bmw->id]);
        ModelCar::create(['name' => 'Série 3', 'brand_id' => $bmw->id]);

        // Sem página no CMS: o controller usa título, subtítulo e texto de reserva.
        $html = $this->get(route('frontend.trade-in'))->assertOk()->getContent();

        $this->assertNewLayoutWithOneH1($html);
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*Vendemos o seu carro\s*</h1>#', $html);
        $this->assertStringContainsString('Confie em nós para obter o melhor preço na retoma do seu veículo.', $html);
        $this->assertStringContainsString('Preencha o formulário e receba uma proposta.', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.trade-in').'">', $html);

        $form = $this->form($html, 'frontend.trade-in-submit');
        $this->assertMatchesRegularExpression('#<form[^>]*method="post"#i', $form);
        foreach (['name', 'phone', 'email', 'brand', 'model', 'submodel', 'year', 'fuel', 'body_type', 'km', 'extras[]', 'sale_type', 'message', '_token', 'company_website', '_form_started'] as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $form, "Campo $name em falta");
        }
        foreach (['Particular', 'Profissional', 'Gasolina', 'Gasóleo', 'Híbrido', 'GPL', 'Berlina', 'Carrinha', 'SUV', 'Comercial', 'Ar Condicionado'] as $v) {
            $this->assertStringContainsString('value="'.$v.'"', $form);
        }
        // Modelo escolhível sem JS (optgroups por marca), sem dados das marcas em JSON
        $this->assertMatchesRegularExpression('#<select name="model"(?![^>]*disabled)[^>]*>#', $form);
        $this->assertMatchesRegularExpression('#<optgroup label="BMW">(?:\s*<option value="[^"]+"\s*>[^<]+</option>)*\s*<option value="i4"\s*>i4</option>#', $form);

        $this->assertStepsVisibleWithoutJs($form, [
            1 => ['brand', 'model', 'submodel', 'year', 'fuel', 'km', 'body_type'],
            2 => ['extras[]'],
            3 => ['sale_type'],
            4 => ['name', 'phone', 'email', 'message'],
        ]);
        $this->assertMatchesRegularExpression('#<script src="[^"]*js/izzy-import-form\.js\?v=\d*" defer></script>#', $html);
    }

    public function test_trade_in_page_uses_cms_content_and_seo(): void
    {
        $this->cmsPage('vendemos-o-seu-carro', ['title' => 'Venda o seu carro connosco', 'subtitle' => 'Subtítulo do CMS.', 'content' => '<p>Texto do <strong>CMS</strong>.</p>'], ['title' => 'Retomas', 'meta_description' => 'Retoma do seu carro.']);

        $html = $this->get(route('frontend.trade-in'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*Venda o seu carro connosco\s*</h1>#', $html);
        $this->assertStringContainsString('Texto do <strong>CMS</strong>.', $html);
        $this->assertStringContainsString('<title>Retomas | '.e(__('seo.title_suffix')).'</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Retoma do seu carro.">', $html);
    }

    public function test_invalid_trade_in_post_keeps_old_input_and_marks_the_field_and_step(): void
    {
        Mail::fake();

        $this->from(route('frontend.trade-in'))->post(route('frontend.trade-in-submit'), [
            'name' => 'Rui Retoma', 'phone' => '913000222', 'email' => 'rui@example.com', 'brand' => 'Seat', 'model' => 'Leon',
            'year' => 2019, 'fuel' => 'Gasóleo', 'body_type' => 'Berlina', 'extras' => ['Ar Condicionado'], '_form_started' => time() - 10,
        ])->assertRedirect(route('frontend.trade-in'))->assertSessionHasErrors(['km', 'sale_type']);
        $this->assertSame(0, Client::count());

        $form = $this->form($this->get(route('frontend.trade-in'))->assertOk()->getContent(), 'frontend.trade-in-submit');

        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 1));
        $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, 2));
        $this->assertStringContainsString('data-has-error', $this->panelTag($form, 3));
        $this->assertStringNotContainsString('data-has-error', $this->panelTag($form, 4));
        $this->assertMatchesRegularExpression('#<input type="number" name="km" id="km"[^>]*aria-invalid="true"[^>]*aria-describedby="[^"]*km-error#', $form);
        $this->assertMatchesRegularExpression('#<p class="iz-field__error" id="km-error">[^<]+</p>#', $form);
        $this->assertMatchesRegularExpression('#name="sale_type"[^>]*aria-invalid="true"[^>]*aria-describedby="sale_type-error"#', $form);
        $this->assertStringNotContainsString('validation.', $form);
        $this->assertStringContainsString('value="Rui Retoma"', $form);
        $this->assertMatchesRegularExpression('#<input type="checkbox" name="extras\[\]"[^>]*value="Ar Condicionado"[^>]*checked#', $form);
        $this->assertMatchesRegularExpression('#<option value="Gasóleo" selected#', $form);
    }

    // ── /venda ────────────────────────────────────────────────────────

    public function test_selling_page_shows_its_own_title_and_cms_content_not_the_legalization_copy(): void
    {
        $this->cmsPage('venda-automovel', [
            'subtitle' => 'Compre o seu próximo carro connosco.',
            'content' => '<p>Texto da <strong>venda</strong>.</p>',
            'enum_venda' => $this->cmsSteps([['Escolha da viatura', '<p>Ajudamos a escolher.</p>'], ['Entrega', '<p>Entregamos o carro.</p>']]),
        ], ['title' => 'Venda automóvel', 'meta_description' => 'Venda de viaturas.']);

        $html = $this->get(route('frontend.selling'))->assertOk()->getContent();

        $this->assertNewLayoutWithOneH1($html);
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*'.preg_quote(e(__('selling.title')), '#').'\s*</h1>#', $html);
        $this->assertStringContainsString('Compre o seu próximo carro connosco.', $html);
        $this->assertStringContainsString('Texto da <strong>venda</strong>.', $html);
        $this->assertStringContainsString('Escolha da viatura', $html);
        $this->assertStringContainsString('Entregamos o carro.', $html);

        // Nada do texto fixo da legalização no conteúdo (o JSON-LD global do layout lista todos os serviços)
        $main = substr($html, strpos($html, '<main'));
        foreach ([__('legalization_page.title'), __('legalization_page.for_whom.items.0'), __('legalization_page.faq.items.0.q'), __('legalization_page.cta.title')] as $text) {
            $this->assertStringNotContainsString(e($text), $main);
        }
        $this->assertStringNotContainsString(__('legalization_page.schema.service.name'), $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.selling').'">', $html);
        $types = $this->jsonLd($html);
        $this->assertArrayNotHasKey('Service', $types);
        $this->assertSame(route('frontend.selling'), $types['BreadcrumbList']['itemListElement'][1]['item']);
        $this->assertStringContainsString('href="'.route('vehicles.list').'"', $html);
    }

    public function test_lang_files_have_the_copy(): void
    {
        foreach (['consignment.page.title', 'consignment.form.title', 'trade_in.form.submit', 'selling.title'] as $key) {
            $this->assertNotSame($key, __($key), "Falta a chave $key");
        }
    }

    public function test_trade_in_only_offers_brands_that_have_models(): void
    {
        $bmw = Brand::create(['name' => 'BMW']);
        ModelCar::create(['name' => 'i4', 'brand_id' => $bmw->id]);
        Brand::create(['name' => 'MarcaSemModelos']);

        $html = $this->get(route('frontend.trade-in'))->assertOk()->getContent();

        $this->assertStringContainsString('<option value="BMW"', $html);
        $this->assertStringNotContainsString('MarcaSemModelos', $html);
    }

    /** Mensagem do antispam (rate limit) para quem navega sem JavaScript. */
    public function test_forms_render_the_rate_limit_error_without_javascript(): void
    {
        $msg = 'Enviou muitos pedidos seguidos. Aguarde alguns minutos.';
        $errors = (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['limite' => $msg]));

        $clean = $this->get(route('frontend.trade-in'))->assertOk()->getContent();
        $this->assertStringNotContainsString($msg, $clean);

        foreach (['frontend.trade-in', 'consignment.evaluation', 'frontend.form-import'] as $route) {
            $html = $this->withSession(['errors' => $errors])->get(route($route))->assertOk()->getContent();

            $this->assertMatchesRegularExpression('#<p class="iz-import-form__alert" role="alert"[^>]*>'.preg_quote($msg, '#').'</p>#', $html, $route);
        }
    }
}
