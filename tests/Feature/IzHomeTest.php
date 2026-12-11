<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageType;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Homepage nova (layouts.iz): hero, serviços, como funciona, confiança, viaturas em destaque e CTA final. */
class IzHomeTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $values = ['phone' => '+351 928 459 346', 'email' => 'geral@exemplo.pt', 'address' => 'Porto', 'logo' => 'settings/logo.png',
            'facebook' => 'https://www.facebook.com/exemplo', 'insta' => 'https://www.instagram.com/exemplo/', 'vat_number' => '000000000'];
        foreach ($values as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }

        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });

        $type = PageType::create(['name' => 'Home']);
        $this->page = Page::create(['title' => 'Home', 'slug' => 'homepage', 'page_type_id' => $type->id]);
    }

    private function home(): string
    {
        return $this->get(route('frontend.home'))->assertOk()->getContent();
    }

    private function vehicle(array $attrs = []): V3Vehicle
    {
        return V3Vehicle::create($attrs + [
            'reference' => V3Vehicle::generateReference(), 'brand' => 'Porsche', 'model' => 'Taycan',
            'show_online' => true, 'status' => 'em_stock',
        ]);
    }

    public function test_home_uses_the_new_layout_with_overlay_header_and_one_h1(): void
    {
        $html = $this->home();

        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertStringNotContainsString('js/jquery.min.js', $html);
        $this->assertStringContainsString('data-header="overlay"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*'.preg_quote(e(__('home.hero.title')), '#').'\s*</h1>#', $html);
        $this->assertSame('Importamos o seu carro. Tratamos de tudo.', __('home.hero.title'));
    }

    public function test_hero_ctas_go_to_the_import_form_and_the_services_anchor(): void
    {
        $html = $this->home();

        $this->assertStringContainsString('href="'.route('frontend.form-import').'"', $html);
        $this->assertStringContainsString(e(__('home.hero.cta_primary')), $html);
        $this->assertSame('Pedir proposta de importação', __('home.hero.cta_primary'));
        $this->assertStringContainsString('href="#servicos"', $html);
        $this->assertStringContainsString('id="servicos"', $html);
        $this->assertStringContainsString(e(__('home.hero.cta_secondary')), $html);
    }

    public function test_hero_image_is_preloaded_with_responsive_webp_and_dimensions(): void
    {
        $html = $this->home();

        $this->assertMatchesRegularExpression('#<link rel="preload" as="image" type="image/webp" fetchpriority="high"[^>]*hero-640\.webp 640w, [^"]*hero-1024\.webp 1024w"#', $html);
        $this->assertMatchesRegularExpression('#<img[^>]*hero-1024\.webp[^>]*width="1024" height="1536"[^>]*fetchpriority="high"#', $html);
        $this->assertStringNotContainsString('img/hero.webp', $html);

        // O hero é a única imagem não lazy do conteúdo além do logótipo
        $content = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
        preg_match_all('#<img\b[^>]*>#', $content, $imgs);
        foreach ($imgs[0] as $img) {
            $this->assertStringContainsString(' alt="', $img);
            $this->assertStringContainsString(' width="', $img);
            $this->assertStringContainsString(' height="', $img);
        }
    }

    public function test_services_steps_and_trust_sections_render_from_lang(): void
    {
        $html = $this->home();

        foreach (['import' => 'frontend.import', 'legalization' => 'frontend.legalization', 'vehicles' => 'vehicles.list'] as $key => $route) {
            $this->assertStringContainsString(e(__("home.services.items.$key.title")), $html);
            $this->assertStringContainsString(e(__("home.services.items.$key.text")), $html);
            $this->assertStringContainsString('href="'.route($route).'"', $html);
        }
        foreach (range(1, 4) as $n) {
            $this->assertStringContainsString(e(__("home.steps.items.$n.title")), $html);
            $this->assertStringContainsString(e(__("home.steps.items.$n.text")), $html);
        }
        $this->assertSame(['Pedido', 'Pesquisa e proposta', 'Compra e transporte', 'Legalização e entrega'],
            array_map(fn ($n) => __("home.steps.items.$n.title"), range(1, 4)));
        $this->assertSame(4, preg_match_all('#<li class="iz-step[ "]#', $html));
        foreach (range(1, 3) as $n) {
            $this->assertStringContainsString(e(__("home.trust.items.$n.title")), $html);
            $this->assertStringContainsString(e(__("home.trust.items.$n.text")), $html);
        }
    }

    public function test_shows_only_published_testimonials_without_statistics(): void
    {
        Testimonial::create(['name' => 'Cliente Exemplo', 'rating' => 5, 'comment' => 'Comentário de teste', 'origin' => 'google', 'published' => true]);
        Testimonial::create(['name' => 'Cliente Oculto', 'rating' => 5, 'comment' => 'Não publicado', 'origin' => 'google', 'published' => false]);

        $html = $this->home();
        $content = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));

        $this->assertStringContainsString(e(__('home.testimonials.title')), $content);
        $this->assertStringContainsString('Cliente Exemplo', $content);
        $this->assertStringContainsString('Comentário de teste', $content);
        $this->assertStringContainsString('aria-label="'.e(__('home.testimonials.rating', ['rating' => 5])).'"', $content);
        // 5 estrelas no cartão + 5 na média da secção.
        $this->assertSame(10, substr_count($content, 'iz-stars__star is-on'));
        $this->assertStringNotContainsString('Cliente Oculto', $content);
        $this->assertStringNotContainsString('Google Reviews', $content);
        $this->assertStringNotContainsString('aggregateRating', $html);
    }

    public function test_testimonials_block_hidden_without_testimonials(): void
    {
        $this->assertStringNotContainsString(e(__('home.testimonials.title')), $this->home());
    }

    public function test_home_does_not_show_partners(): void
    {
        \App\Models\Partner::create(['name' => 'Parceiro X', 'image' => 'partners/x.png', 'show_on_site' => true]);

        $this->assertStringNotContainsString('partners/x.png', $this->home());
    }

    public function test_featured_vehicles_block_shows_published_vehicles_with_price_and_link(): void
    {
        $v = $this->vehicle(['asking_price' => 45990, 'year' => 2021, 'kilometers' => 32000, 'fuel' => 'Elétrico']);
        V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'v3/capa.jpg', 'order_position' => 0, 'is_cover' => true]);
        $this->vehicle(['brand' => 'Escondido', 'show_online' => false]);

        $html = $this->home();

        $this->assertStringContainsString(e(__('home.vehicles.title')), $html);
        $this->assertStringContainsString('href="'.route('vehicles.details', ['brand' => 'porsche', 'model' => 'taycan', 'id' => $v->reference]).'"', $html);
        $this->assertStringContainsString(e(iz_money(45990)), $html);
        $this->assertStringContainsString('storage/v3/capa.jpg', $html);
        $this->assertMatchesRegularExpression('#<img[^>]*storage/v3/capa\.jpg[^>]*loading="lazy"#', $html);
        $this->assertStringNotContainsString('Escondido', $html);
        $this->assertStringContainsString('href="'.route('vehicles.list').'"', $html);
    }

    public function test_featured_vehicle_without_price_or_photo_renders_without_error(): void
    {
        $this->vehicle(['asking_price' => null, 'brand' => 'Volvo', 'model' => 'XC40', 'status' => 'reservado']);

        $html = $this->home();

        $this->assertStringContainsString('Volvo', $html);
        $this->assertStringContainsString(e(__('vehicles.status.reservado')), $html);
        $this->assertStringNotContainsString('img/no-image.png', $html);
    }

    public function test_featured_vehicles_block_is_absent_without_published_vehicles(): void
    {
        $html = $this->home();

        $this->assertStringNotContainsString(e(__('home.vehicles.title')), $html);
        $this->assertStringNotContainsString('iz-home-vehicles', $html);
    }

    public function test_final_cta_offers_the_import_form_and_whatsapp(): void
    {
        $html = $this->home();

        $this->assertStringContainsString(e(__('home.cta.title')), $html);
        $this->assertStringContainsString(e(__('home.cta.text')), $html);
        $this->assertMatchesRegularExpression('#class="[^"]*iz-cta[^"]*"#', $html);
        // Link de WhatsApp no CTA (para além do botão flutuante do layout)
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'https://wa.me/351928459346'));
        $this->assertStringContainsString(e(__('home.cta.whatsapp')), $html);
    }

    public function test_seo_comes_from_the_page_and_json_ld_is_kept(): void
    {
        $this->page->seo()->create([
            'title' => 'Importação de carros',
            'meta_description' => 'Descrição da homepage.',
            'meta_keywords' => 'importar carro',
            'canonical_url' => 'https://izzycar.pt/',
            'og_title' => 'Título OG',
            'og_image' => 'https://izzycar.pt/storage/og.jpg',
        ]);

        $html = $this->home();

        $this->assertStringContainsString('<title>Importação de carros'.e(__('seo.title_suffix')).'</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Descrição da homepage.">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://izzycar.pt/">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Título OG">', $html);
        $this->assertStringContainsString('<meta property="og:image" content="https://izzycar.pt/storage/og.jpg">', $html);
        $this->assertStringContainsString('<meta name="keywords" content="importar carro">', $html);
        $this->assertSame(1, substr_count($html, '<title>'));
        $this->assertStringContainsString('"@type": "AutoDealer"', $html);
    }

    public function test_canonical_falls_back_to_the_home_url_without_seo_record(): void
    {
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.home').'">', $this->home());
    }
}
