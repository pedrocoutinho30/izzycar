<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Legalization;
use App\Models\LegalizationDocument;
use App\Models\Page;
use App\Models\PageContent;
use App\Models\PageType;
use App\Models\Setting;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Página de legalização (x-iz.service-page) e estado público da legalização (layouts.iz). */
class IzLegalizationPageTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private Page $page;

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

        $type = PageType::create(['name' => 'Serviço']);
        $this->page = Page::create(['title' => 'Legalização Automóvel', 'slug' => 'legalizacao-automovel', 'page_type_id' => $type->id]);
    }

    private function fillCms(string $content = '<p>Tratamos da <strong>legalização</strong> do seu carro.</p>'): void
    {
        $steps = [];
        foreach ([['Número de homologação', '<p>Pedido ao IMT.</p>'], ['Inspeção B', '<p>Modelo 112.</p>']] as [$title, $text]) {
            $p = Page::create(['title' => $title, 'slug' => uniqid('s'), 'page_type_id' => $this->page->page_type_id]);
            PageContent::create(['page_id' => $p->id, 'field_name' => 'title', 'field_value' => $title]);
            PageContent::create(['page_id' => $p->id, 'field_name' => 'content', 'field_value' => $text]);
            $steps[] = $p->id;
        }

        foreach (['subtitle' => 'Processo gerido do início ao fim.', 'content' => $content, 'enum' => json_encode($steps)] as $name => $value) {
            PageContent::create(['page_id' => $this->page->id, 'field_name' => $name, 'field_value' => $value]);
        }

        $this->page->seo()->create(['title' => 'Legalização automóvel', 'meta_description' => 'Legalizamos o seu carro importado.', 'meta_keywords' => 'legalizar carro']);
    }

    private function legalization(array $over = []): Legalization
    {
        return Legalization::create($over + [
            'marca' => 'Tesla', 'modelo' => 'Model 3', 'combustivel' => 'Elétrico', 'matricula' => 'AA-00-AA', 'steps_completed' => [1, 2],
        ]);
    }

    // ── /legalizacao ──────────────────────────────────────────────────

    public function test_page_uses_the_new_layout_with_one_h1_cms_content_and_the_form_cta(): void
    {
        $this->fillCms();
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();

        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertStringNotContainsString('js/jquery.min.js', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*'.preg_quote(__('legalization_page.title'), '#').'\s*</h1>#', $html);
        $this->assertStringContainsString('Processo gerido do início ao fim.', $html);
        $this->assertStringContainsString('Tratamos da <strong>legalização</strong> do seu carro.', $html);
        $this->assertStringContainsString('Número de homologação', $html);
        $this->assertStringContainsString('Modelo 112.', $html);
        $this->assertStringContainsString('href="'.route('frontend.legalization-form').'"', $html);
        $this->assertStringContainsString('href="tel:+351928459346"', $html);
        $this->assertStringNotContainsString('linear-gradient', $html);
        $this->assertStringNotContainsString('<style>', $html);
    }

    public function test_page_has_faq_in_details_and_structured_data(): void
    {
        $this->fillCms();
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(2, substr_count($html, '<details'));
        $this->assertStringContainsString('<title>Legalização automóvel | ', $html);
        $this->assertStringContainsString('<link rel="canonical" href="', $html);
        $this->assertStringContainsString('name="keywords" content="legalizar carro"', $html);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $types = [];
        foreach ($m[1] as $json) {
            $d = json_decode($json, true);
            $this->assertIsArray($d, 'JSON-LD inválido: '.$json);
            $types[] = $d['@type'] ?? null;
        }
        foreach (['Service', 'BreadcrumbList', 'HowTo', 'FAQPage'] as $t) {
            $this->assertContains($t, $types);
        }
    }

    public function test_page_has_isv_special_regimes_section_with_structured_data(): void
    {
        $this->fillCms();
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();

        $this->assertStringContainsString('id="regimes-especiais-isv"', $html);
        $this->assertStringContainsString('href="#regimes-especiais-isv"', $html);
        $this->assertStringContainsString('Transferência de residência', $html);
        $this->assertStringContainsString('"@type":"ItemList"', $html);
        $this->assertStringContainsString('Existem regimes especiais de ISV', $html);
    }

    public function test_page_renders_without_optional_cms_content(): void
    {
        PageContent::create(['page_id' => $this->page->id, 'field_name' => 'content', 'field_value' => '']);
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('href="'.route('frontend.legalization-form').'"', $html);
    }

    public function test_h1_in_cms_rich_text_does_not_create_a_second_h1(): void
    {
        $this->fillCms('<h1>Título do editor</h1><p>Texto.</p>');
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<h2>Título do editor</h2>', $html);
    }

    public function test_service_page_component_downgrades_h1_in_slots(): void
    {
        $html = Blade::render(
            '<x-iz.service-page title="Título da página"><x-slot:intro><h1>Intro</h1></x-slot:intro><x-slot:steps><li><H1 class="a">Passo</H1></li></x-slot:steps><section><h1>Extra</h1></section></x-iz.service-page>'
        );

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
        $this->assertStringContainsString('<h1 class="iz-h1 iz-service__title">Título da página</h1>', $html);
        $this->assertStringContainsString('<h2>Intro</h2>', $html);
        $this->assertStringContainsString('Passo</h2>', $html);
        $this->assertStringContainsString('<h2>Extra</h2>', $html);
        $this->assertStringNotContainsString('</h1>Extra', $html);
    }

    public function test_import_includes_item_does_not_imply_isv_cost(): void
    {
        $this->assertContains('Tratamento do ISV, inspeção e matrícula.', __('import.page.includes.items'));
    }

    // ── /legalizacao/estado/{token} ───────────────────────────────────

    public function test_status_page_uses_the_new_layout_and_keeps_noindex(): void
    {
        $l = $this->legalization();
        LegalizationDocument::create(['legalization_id' => $l->id, 'tipo' => array_key_first(Legalization::DOCUMENTOS), 'nome_original' => 'a.pdf', 'caminho' => 'x/a.pdf']);

        $html = $this->get(route('frontend.legalization.status', $l->token))->assertOk()->getContent();

        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*Tesla Model 3\s*</h1>#', $html);
        $this->assertStringContainsString('AA-00-AA', $html);
        $this->assertStringContainsString('29%', $html);
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('aria-valuenow="29"', $html);
        $this->assertStringContainsString('Obter número de homologação nacional no IMT', $html);
        $this->assertStringContainsString('aria-current="step"', $html);
        $this->assertStringNotContainsString('linear-gradient', $html);
        $this->assertStringNotContainsString('<style>', $html);
        $this->assertStringContainsString('href="'.route('frontend.form-import').'"', $html);
    }

    public function test_status_page_invoice_link_only_when_there_is_an_invoice(): void
    {
        $l = $this->legalization();
        $this->get(route('frontend.legalization.status', $l->token))
            ->assertOk()
            ->assertDontSee(route('frontend.legalization.status.invoice', $l->token), false);

        $l->update(['invoice_path' => 'legalizations/1/fatura.pdf']);
        $this->get(route('frontend.legalization.status', $l->token))
            ->assertOk()
            ->assertSee('href="'.route('frontend.legalization.status.invoice', $l->token).'"', false);
    }

    public function test_status_page_invalid_token_is_404_and_client_language_is_kept(): void
    {
        $this->get(route('frontend.legalization.status', 'token-inexistente'))->assertNotFound();

        $client = Client::create(['name' => 'Tom', 'language' => 'en', 'is_lead' => false, 'lead_status' => 'nova']);
        $l = $this->legalization(['client_id' => $client->id]);
        $this->get(route('frontend.legalization.status', $l->token))
            ->assertOk()
            ->assertSee('Process tracking')
            ->assertSee('License plate');
    }
}
