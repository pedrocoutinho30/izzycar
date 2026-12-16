<?php

namespace Tests\Feature;

use App\Enums\ImportDealStatus;
use App\Models\ImportDeal;
use App\Models\FormProposal;
use App\Models\MarketingPost;
use App\Models\Setting;
use App\Services\ImportDealMarketing;
use App\Services\ImportDealPricing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Oportunidades de Importação: cálculos, backoffice, páginas públicas, pedido associado, Marketing Studio e sitemap. */
class ImportDealsTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');
        Storage::fake('public');
        // A homepage precisa de uma página "homepage" e da função FIELD() do MySQL.
        \Illuminate\Support\Facades\DB::connection()->getPdo()->sqliteCreateFunction('FIELD', fn ($v, ...$l) => ($i = array_search($v, $l, true)) === false ? 0 : $i + 1);
        $type = \App\Models\PageType::create(['name' => 'Home']);
        \App\Models\Page::create(['title' => 'Home', 'slug' => 'homepage', 'page_type_id' => $type->id]);
    }


    private function deal(array $o = []): ImportDeal
    {
        return ImportDeal::create($o + [
            'brand' => 'Tesla', 'model' => 'Model 3', 'version' => 'Long Range', 'year' => 2024, 'mileage' => 35000, 'fuel' => 'Elétrico',
            'origin_country' => 'Alemanha', 'pricing_mode' => 'detailed', 'purchase_price' => 20000, 'transport_cost' => 800, 'isv_cost' => 0,
            'fees_cost' => 1500, 'reference_price' => 29900, 'status' => 'publicada', 'published_at' => now()->subDay(),
            'source_url' => 'https://interno.test/anuncio', 'seller_name' => 'Vendedor Secreto', 'internal_notes' => 'nota interna',
        ]);
    }

    private function payload(array $o = []): array
    {
        return $o + ['brand' => 'Audi', 'model' => 'A3', 'pricing_mode' => 'detailed', 'purchase_price' => 15000, 'transport_cost' => 700, 'reference_price' => 20000, 'status' => 'rascunho'];
    }

    public function test_calculo_detalhado_e_poupanca(): void
    {
        $d = $this->deal();
        $this->assertEquals(22300, $d->turnkey_price);
        $this->assertEquals(7600, $d->savings_amount);
        $this->assertEquals(25.42, $d->savings_percent);
        $this->assertSame('tesla-model-3-long-range-2024', $d->slug);
    }

    public function test_modo_manual_usa_o_preco_final_sem_somar_custos(): void
    {
        $d = $this->deal(['pricing_mode' => 'manual', 'turnkey_manual' => 25900]);
        $this->assertEquals(25900, $d->turnkey_price);
        $this->assertEquals(4000, $d->savings_amount);
    }

    public function test_sem_referencia_nao_ha_poupanca_e_negativa_nao_aparece(): void
    {
        $d = $this->deal(['reference_price' => null]);
        $this->assertNull($d->savings_amount);
        $this->assertFalse($d->showSavings());
        $d->update(['reference_price' => 10000]);
        $this->assertLessThan(0, (float) $d->savings_amount);
        $this->assertFalse($d->showSavings());
        $this->get(route('frontend.import-deals.show', $d->slug))->assertOk()->assertDontSee('Poupança potencial');
    }

    public function test_backoffice_cria_edita_duplica_e_muda_estado(): void
    {
        $admin = $this->backofficeUser('admin');
        $this->actingAs($admin)->post(route('admin.import-deals.store'), $this->payload())->assertRedirect();
        $deal = ImportDeal::firstOrFail();
        $this->assertSame(ImportDealStatus::Rascunho, $deal->status);
        $this->assertEquals(15700, $deal->turnkey_price);

        $this->actingAs($admin)->put(route('admin.import-deals.update', $deal), $this->payload(['version' => 'Sportback']))->assertSessionHasNoErrors();
        $this->assertSame('Sportback', $deal->fresh()->version);

        $this->actingAs($admin)->post(route('admin.import-deals.duplicate', $deal))->assertRedirect();
        $this->assertSame(2, ImportDeal::count());

        $this->actingAs($admin)->post(route('admin.import-deals.status', $deal), ['to' => 'publicada'])->assertSessionHasNoErrors();
        $deal->refresh();
        $this->assertTrue($deal->isLive());
        $this->assertNotNull($deal->expires_at);

        $this->actingAs($admin)->post(route('admin.import-deals.status', $deal), ['to' => 'indisponivel']);
        $this->assertSame(ImportDealStatus::Indisponivel, $deal->fresh()->status);

        $this->actingAs($admin)->get(route('admin.import-deals.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.import-deals.edit', $deal))->assertOk()->assertSee('Gerar publicação');
        $this->actingAs($admin)->get(route('admin.import-deals.preview', $deal))->assertOk();
    }

    public function test_fotos_exigem_confirmacao_de_direitos_e_gerem_capa(): void
    {
        $admin = $this->backofficeUser('admin');
        $foto = fn () => UploadedFile::fake()->image('a.jpg', 1200, 800);
        $this->actingAs($admin)->post(route('admin.import-deals.store'), $this->payload(['photos' => [$foto()]]))->assertSessionHasErrors('photo_rights_confirmed');
        $this->actingAs($admin)->post(route('admin.import-deals.store'), $this->payload(['photos' => [$foto(), $foto()], 'photo_rights_confirmed' => 1]))->assertSessionHasNoErrors();
        $deal = ImportDeal::firstOrFail();
        $this->assertSame(2, $deal->photos()->count());
        $this->assertSame(1, $deal->photos()->where('is_cover', true)->count());
        $second = $deal->photos()->where('is_cover', false)->first();
        $this->actingAs($admin)->post(route('admin.import-deals.photos.cover', [$deal, $second]));
        $this->assertTrue($second->fresh()->is_cover);
        $this->actingAs($admin)->delete(route('admin.import-deals.photos.destroy', [$deal, $second]));
        $this->assertSame(1, $deal->photos()->count());
        $this->assertTrue($deal->photos()->first()->is_cover);
    }

    public function test_agendada_expirada_e_listagem_publica(): void
    {
        $live = $this->deal();
        $sched = $this->deal(['model' => 'Model Y', 'status' => 'agendada', 'published_at' => now()->addDay()]);
        $due = $this->deal(['model' => 'Model S', 'status' => 'agendada', 'published_at' => now()->subHour()]);
        $exp = $this->deal(['model' => 'Roadster', 'expires_at' => now()->subMinute()]);
        $draft = $this->deal(['model' => 'Cybertruck', 'status' => 'rascunho']);

        $this->assertSame(ImportDealStatus::Expirada, $exp->effectiveStatus());
        $r = $this->get(route('frontend.import-deals.index'))->assertOk();
        $r->assertSee('Model 3')->assertSee('Model S')->assertDontSee('Model Y')->assertDontSee('Roadster')->assertDontSee('Cybertruck');
        $this->get(route('frontend.import-deals.show', $sched->slug))->assertNotFound();
        $this->get(route('frontend.import-deals.show', $draft->slug))->assertNotFound();
    }

    public function test_filtros_e_ordenacao(): void
    {
        $this->deal();
        $this->deal(['brand' => 'BMW', 'model' => 'i4', 'fuel' => 'Elétrico', 'purchase_price' => 30000, 'reference_price' => 31000]);
        $this->deal(['brand' => 'Audi', 'model' => 'A4', 'fuel' => 'Diesel', 'purchase_price' => 10000, 'reference_price' => 20000]);

        $this->get(route('frontend.import-deals.index', ['marca' => 'BMW']))->assertSee('i4')->assertDontSee('A4');
        $this->get(route('frontend.import-deals.index', ['combustivel' => 'Diesel']))->assertSee('A4')->assertDontSee('i4');
        $this->get(route('frontend.import-deals.index', ['preco_max' => 15000]))->assertSee('A4')->assertDontSee('i4');
        $html = $this->get(route('frontend.import-deals.index', ['ordem' => 'price_desc']))->getContent();
        $this->assertLessThan(strpos($html, 'A4'), strpos($html, 'i4'));
        $html = $this->get(route('frontend.import-deals.index', ['ordem' => 'savings']))->getContent();
        $this->assertLessThan(strpos($html, 'Model 3'), strpos($html, 'A4'));
    }

    public function test_estado_vazio(): void
    {
        $this->get(route('frontend.import-deals.index'))->assertOk()->assertSee('Estamos a selecionar novas oportunidades')->assertSee('Pedir cotação de importação');
    }

    public function test_pagina_publica_nao_expoe_dados_internos_nem_stock_schema(): void
    {
        $d = $this->deal(['included' => "Aquisição\nTransporte", 'reasons' => 'Preço competitivo']);
        $r = $this->get(route('frontend.import-deals.show', $d->slug))->assertOk();
        $this->assertMatchesRegularExpression('/22\D{1,8}300/u', $r->getContent());
        $r->assertSee('Preço competitivo')->assertSee('não constitui uma proposta comercial vinculativa');
        $r->assertDontSee('interno.test')->assertDontSee('Vendedor Secreto')->assertDontSee('nota interna');
        $r->assertDontSee('"@type":"Product"', false)->assertDontSee('"@type":"Vehicle"', false)->assertDontSee('"@type":"Offer"', false);
        $r->assertSee('index, follow', false);
    }

    public function test_indisponivel_mantem_pagina_com_mensagem_noindex_e_sem_preco(): void
    {
        $d = $this->deal(['status' => 'indisponivel']);
        $r = $this->get(route('frontend.import-deals.show', $d->slug))->assertOk();
        $r->assertSee('já não se encontra disponível')->assertSee('Encontrar uma viatura semelhante')->assertSee('noindex', false);
        $this->assertDoesNotMatchRegularExpression('/22\D{1,8}300/u', $r->getContent());
        $this->get(route('frontend.import-deals.index'))->assertDontSee('Model 3');
    }

    public function test_visualizacao_cta_e_partilha_contam_por_origem(): void
    {
        $d = $this->deal();
        $this->get(route('frontend.import-deals.show', [$d->slug, 'utm_source' => 'instagram']))->assertOk();
        $this->get(route('frontend.import-deals.show', $d->slug), ['User-Agent' => 'Googlebot'])->assertOk();
        $this->assertSame(1, $d->fresh()->views_count);
        $this->assertSame('instagram', $d->events()->where('type', 'view')->value('channel'));

        $this->get(route('frontend.import-deals.cta', [$d->slug, 'canal' => 'instagram']))
            ->assertRedirect(route('frontend.form-import', ['oportunidade' => $d->slug, 'canal' => 'instagram']));
        $this->post(route('frontend.import-deals.share', $d->slug), ['canal' => 'whatsapp'])->assertNoContent();
        $d->refresh();
        $this->assertSame([1, 1], [$d->cta_clicks, $d->share_clicks]);
    }

    public function test_formulario_prepreenchido_e_pedido_associado_a_oportunidade(): void
    {
        $d = $this->deal();
        $this->get(route('frontend.form-import', ['oportunidade' => $d->slug, 'canal' => 'facebook']))->assertOk()
            ->assertSee('name="import_deal" value="'.$d->slug.'"', false)->assertSee('value="facebook"', false)->assertSee('Tesla', false);

        $this->post(route('frontend.import-submit'), [
            'name' => 'Cliente Teste', 'phone' => '912345678', 'email' => 'cliente@teste.pt', 'buyer_type' => 'particular',
            'payment_type' => 'pronto_pagamento', 'estimated_purchase_date' => 'imediato', 'data_processing_consent' => 1,
            'import_deal' => $d->slug, 'origin_channel' => 'facebook', 'brand' => 'Tesla', 'model' => 'Model 3',
        ])->assertSessionHasNoErrors();

        $p = FormProposal::firstOrFail();
        $this->assertSame($d->id, $p->import_deal_id);
        $this->assertSame('facebook', $p->origin_channel);
    }

    public function test_pedido_com_slug_invalido_e_ignorado(): void
    {
        $this->post(route('frontend.import-submit'), [
            'name' => 'Cliente Teste', 'phone' => '912345678', 'email' => 'cliente@teste.pt', 'buyer_type' => 'particular',
            'payment_type' => 'pronto_pagamento', 'estimated_purchase_date' => 'imediato', 'data_processing_consent' => 1, 'import_deal' => 'nao-existe',
        ])->assertSessionHasNoErrors();
        $this->assertNull(FormProposal::firstOrFail()->import_deal_id);
    }

    public function test_configuracoes_desligam_pagina_menu_e_homepage(): void
    {
        $d = $this->deal();
        (new \Database\Seeders\ImportDealSettingsSeeder)->run();
        (new \Database\Seeders\ImportDealSettingsSeeder)->run();
        Setting::whereIn('label', ['import_deals_menu', 'import_deals_home'])->update(['value' => '1']);
        Setting::flushCache();
        $this->get(route('frontend.home'))->assertSee('Ver todas as oportunidades');
        $this->get(route('frontend.home'))->assertSee('Oportunidades');

        Setting::where('label', 'import_deals_enabled')->update(['value' => '0']);
        Setting::flushCache();
        $this->get(route('frontend.import-deals.index'))->assertNotFound();
        $this->get(route('frontend.import-deals.show', $d->slug))->assertNotFound();
        $this->get(route('frontend.home'))->assertDontSee('Ver todas as oportunidades');
        $this->assertSame(1, ImportDeal::count());
        $this->assertStringNotContainsString('oportunidades-importacao', app(\App\Support\Sitemap\SitemapBuilder::class)->xml());
    }

    public function test_homepage_esconde_seccao_sem_oportunidades_ativas(): void
    {
        $this->get(route('frontend.home'))->assertDontSee('Ver todas as oportunidades');
    }

    public function test_por_omissao_menu_homepage_e_sitemap_nao_mostram_oportunidades(): void
    {
        $d = $this->deal();
        // A página existe e responde, mas nada aponta para ela até ligar o menu nas Configurações.
        $this->get(route('frontend.import-deals.show', $d->slug))->assertOk();
        $home = $this->get(route('frontend.home'));
        $home->assertDontSee('Ver todas as oportunidades');
        $home->assertDontSee('/oportunidades-importacao');
        $this->assertStringNotContainsString('oportunidades-importacao', app(\App\Support\Sitemap\SitemapBuilder::class)->xml());
    }

    public function test_sitemap_so_inclui_ativas(): void
    {
        Setting::updateOrCreate(['label' => 'import_deals_menu'], ['title' => 'menu', 'type' => 'boolean', 'value' => '1']);
        Setting::flushCache();
        $a = $this->deal();
        $b = $this->deal(['model' => 'Model Y', 'status' => 'indisponivel']);
        $xml = app(\App\Support\Sitemap\SitemapBuilder::class)->xml();
        $this->assertStringContainsString('/oportunidades-importacao/'.$a->slug, $xml);
        $this->assertStringNotContainsString($b->slug, $xml);
    }

    public function test_marketing_studio_cria_post_com_dados_fotos_e_texto(): void
    {
        $admin = $this->backofficeUser('admin');
        $this->actingAs($admin)->post(route('admin.import-deals.store'), $this->payload(['photos' => [UploadedFile::fake()->image('a.jpg', 1200, 800)], 'photo_rights_confirmed' => 1, 'highlights' => "Pack AMG\nTeto"]));
        $deal = ImportDeal::firstOrFail();

        $this->actingAs($admin)->post(route('admin.import-deals.marketing', $deal), ['format' => 'story'])->assertRedirect();
        $post = MarketingPost::firstOrFail();
        $this->assertSame('oportunidade', $post->template);
        $this->assertSame(ImportDeal::class, $post->source_type);
        $this->assertEquals(15700, $post->data['price']);
        $this->assertEquals(4300, $post->data['savings']);
        $this->assertCount(1, $post->data['photos']);
        Storage::disk('public')->assertExists($post->data['photos'][0]['path']);
        $this->assertStringContainsString('OPORTUNIDADE DE IMPORTAÇÃO', $post->caption);
        $this->assertStringContainsString('utm_source=instagram', $post->caption);
        $this->assertStringContainsString('Valores estimados', $post->caption);
        $this->actingAs($admin)->get(route('admin.marketing.editor', $post))->assertOk()->assertSee('Estimativa chave na mão');
    }

    public function test_texto_sem_referencia_nao_menciona_poupanca_nem_inventa(): void
    {
        $d = $this->deal(['reference_price' => null]);
        $c = app(ImportDealMarketing::class)->caption($d);
        $this->assertStringNotContainsString('Poupança', $c['caption']);
        $this->assertStringNotContainsString('Referência em Portugal', $c['caption']);
        $this->assertStringContainsString('Estimativa chave na mão: 22.300 €', $c['caption']);
        $this->assertLessThanOrEqual(6, count(explode(' ', $c['hashtags'])));
    }

    public function test_permissoes_do_backoffice(): void
    {
        $this->get(route('admin.import-deals.index'))->assertRedirect();
        $d = $this->deal();
        $this->get(route('admin.import-deals.edit', $d))->assertRedirect();
    }

    public function test_funcao_de_canal(): void
    {
        $this->assertSame('instagram', ImportDealPricing::channel('instagram', null));
        $this->assertSame('organica', ImportDealPricing::channel(null, 'https://www.google.com/'));
        $this->assertSame('direto', ImportDealPricing::channel(null, null));
        $this->assertSame('whatsapp', ImportDealPricing::channel(null, 'https://wa.whatsapp.com/x'));
    }

    public function test_formulario_usa_selects_e_listas_de_checkboxes(): void
    {
        $admin = $this->backofficeUser('admin');
        $this->actingAs($admin)->post(route('admin.import-deals.store'), $this->payload([
            'reasons' => ['Primeiro proprietário', 'Equipamento completo'],
            'included' => ['ISV', 'Transporte para Portugal'],
        ]))->assertSessionHasNoErrors();

        $deal = ImportDeal::latest('id')->first();
        $this->assertSame(['Primeiro proprietário', 'Equipamento completo'], $deal->lines($deal->reasons));
        $this->assertSame(['ISV', 'Transporte para Portugal'], $deal->lines($deal->included));

        $html = $this->actingAs($admin)->get(route('admin.import-deals.edit', $deal))->assertOk()->getContent();
        $this->assertStringContainsString('name="brand"', $html);
        $this->assertStringContainsString('<select name="fuel"', $html);
        $this->assertMatchesRegularExpression('/name="reasons\[\]"[^>]*value="Primeiro proprietário" checked/', $html);
        $this->assertMatchesRegularExpression('/name="included\[\]"[^>]*value="ISV" checked/', $html);
    }
}
