<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\V3Vehicle;
use App\Models\V3VehiclePhoto;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Detalhe público de viatura (/viaturas/{marca}/{modelo}/{referência}) no layout iz.
 * Os testes de caracterização (JSON-LD, SEO, 404) foram escritos contra a página antiga
 * (vehicles-detail-desktop/-mobile + modais) e têm de continuar a passar com a nova.
 */
class IzVehicleDetailTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Cache::forever('frontend_menus', collect());
        Cache::forever('site_logo', '');
        foreach (['address', 'email', 'facebook', 'insta', 'phone', 'vat_number'] as $label) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => '+351928459346']);
        }
        Setting::create(['title' => 'logo', 'label' => 'logo', 'type' => 'image', 'value' => 'settings/logo.png']);

        // O controlador usa FIELD() (MySQL) nas viaturas recentes; emulado no SQLite.
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($value, ...$list) {
            $i = array_search($value, $list, true);

            return $i === false ? 0 : $i + 1;
        });
    }

    /** Viatura completa: preço público, foto de capa (a 2.ª) e todos os campos do JSON-LD. */
    private function fullVehicle(array $attrs = [], bool $photos = true): V3Vehicle
    {
        $v = V3Vehicle::create($attrs + [
            'reference' => 'V3-2026-042', 'brand' => 'BMW', 'model' => 'Série 3', 'version' => '320d Pack M',
            'year' => 2020, 'kilometers' => 85000, 'fuel' => 'diesel', 'color' => 'Preto',
            'power' => 190, 'cylinder_capacity' => 1995, 'asking_price' => 27900.4,
            'status' => 'em_stock', 'show_online' => true,
        ]);
        if ($photos) {
            V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'vehicles/a.jpg', 'order_position' => 1, 'is_cover' => false, 'focal_x' => 30, 'focal_y' => 60]);
            V3VehiclePhoto::create(['v3_vehicle_id' => $v->id, 'path' => 'vehicles/b.jpg', 'order_position' => 2, 'is_cover' => true]);
        }

        return $v;
    }

    private function url(V3Vehicle $v): string
    {
        return route('vehicles.details', ['brand' => Str::slug($v->brand), 'model' => Str::slug($v->model), 'id' => $v->reference]);
    }

    private function page(V3Vehicle $v): string
    {
        return $this->get($this->url($v))->assertOk()->getContent();
    }

    private function main(string $html): string
    {
        return Str::between($html, '<main', '</main>');
    }

    /** @return array<int, array<string, mixed>> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }

    private function block(array $blocks, string $type): ?array
    {
        $found = array_values(array_filter($blocks, fn ($b) => ($b['@type'] ?? null) === $type));

        return $found[0] ?? null;
    }

    // ── Caracterização (escrita contra a página antiga) ────────────────────

    public function test_characterization_car_json_ld_is_unchanged(): void
    {
        $v = $this->fullVehicle();
        $url = $this->url($v);
        $blocks = $this->jsonLd($this->page($v));

        $this->assertSame(1, count(array_filter($blocks, fn ($b) => ($b['@type'] ?? null) === 'Car')));
        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            'name' => 'BMW Série 3 320d Pack M',
            'brand' => ['@type' => 'Brand', 'name' => 'BMW'],
            'model' => 'Série 3',
            'image' => url(asset('storage/vehicles/b.jpg')), // JSON-LD: URL absoluto (StructuredData, Task 4 SEO)
            'url' => $url,
            'itemCondition' => 'https://schema.org/UsedCondition',
            'vehicleConfiguration' => '320d Pack M',
            'vehicleModelDate' => '2020',
            'mileageFromOdometer' => ['@type' => 'QuantitativeValue', 'value' => 85000, 'unitCode' => 'KMT'],
            'fuelType' => 'Diesel',
            'color' => 'Preto',
            'productID' => 'V3-2026-042',
            'engineDisplacement' => ['@type' => 'QuantitativeValue', 'value' => 1995, 'unitCode' => 'CMQ'],
            'vehicleEngine' => ['@type' => 'EngineSpecification', 'enginePower' => ['@type' => 'QuantitativeValue', 'value' => 190, 'unitCode' => 'BHP']],
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'price' => '27900',
                'priceCurrency' => 'EUR',
                'itemCondition' => 'https://schema.org/UsedCondition',
                'availability' => 'https://schema.org/InStock',
                'seller' => ['@type' => 'AutoDealer', '@id' => 'https://izzycar.pt/#autodealer', 'name' => 'Izzycar'],
            ],
        ], $this->block($blocks, 'Car'));
    }

    public function test_characterization_breadcrumb_json_ld_is_unchanged(): void
    {
        $v = $this->fullVehicle();
        $blocks = $this->jsonLd($this->page($v));

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                // O trilho em JSON-LD é o trilho visível (Início › Viaturas › título da ficha) (Task 4 SEO, fix 1).
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => route('frontend.home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Viaturas', 'item' => route('vehicles.list')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'BMW Série 3 320d Pack M', 'item' => $this->url($v)],
            ],
        ], $this->block($blocks, 'BreadcrumbList'));
    }

    public function test_characterization_minimal_vehicle_json_ld(): void
    {
        // Sem fotos, sem versão/ano/km/combustível/cor/cilindrada/potência: só os campos fixos + logótipo.
        $v = V3Vehicle::create([
            'reference' => 'V3-2026-007', 'brand' => 'Audi', 'model' => 'A4',
            'asking_price' => 15000, 'status' => 'em_stock', 'show_online' => true,
        ]);
        $url = $this->url($v);
        $blocks = $this->jsonLd($this->page($v));

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            'name' => 'Audi A4',
            'brand' => ['@type' => 'Brand', 'name' => 'Audi'],
            'model' => 'A4',
            'image' => url(asset('img/logo-transparente.jpeg')), // JSON-LD: URL absoluto
            'url' => $url,
            'itemCondition' => 'https://schema.org/UsedCondition',
            'productID' => 'V3-2026-007',
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'price' => '15000',
                'priceCurrency' => 'EUR',
                'itemCondition' => 'https://schema.org/UsedCondition',
                'availability' => 'https://schema.org/InStock',
                'seller' => ['@type' => 'AutoDealer', '@id' => 'https://izzycar.pt/#autodealer', 'name' => 'Izzycar'],
            ],
        ], $this->block($blocks, 'Car'));
        $this->assertSame('Audi A4', $this->block($blocks, 'BreadcrumbList')['itemListElement'][2]['name']);
    }

    public function test_characterization_seo_meta_is_unchanged(): void
    {
        $v = $this->fullVehicle();
        $url = $this->url($v);
        $html = $this->page($v);
        $desc = 'BMW Série 3 320d Pack M à venda na Izzycar. Ano 2020. 85.000 km. Diesel. 27.900 €. Carros usados de qualidade em Portugal.';
        $og = 'BMW Série 3 320d Pack M 2020 | Izzycar';
        $img = url('storage/vehicles/b.jpg'); // og:image absoluto (antes asset(): caminho relativo com ASSET_URL='/')

        $this->assertStringContainsString('<title>BMW Série 3 320d Pack M 2020 Usado à Venda | Izzycar</title>', $html);
        $this->assertMatchesRegularExpression('#<meta name="description" content="'.preg_quote(e($desc), '#').'"#', $html);
        $this->assertMatchesRegularExpression('#<link rel="canonical" href="'.preg_quote($url, '#').'"#', $html);
        foreach ([
            'og:type' => 'product', 'og:locale' => 'pt_PT', 'og:site_name' => 'Izzycar', 'og:url' => $url,
            'og:title' => $og, 'og:description' => $desc, 'og:image' => $img, 'og:image:secure_url' => $img,
            'og:image:width' => '1200', 'og:image:height' => '630', 'og:image:alt' => 'BMW Série 3 320d Pack M',
        ] as $prop => $content) {
            $this->assertMatchesRegularExpression('#<meta property="'.preg_quote($prop, '#').'"\s+content="'.preg_quote(e($content), '#').'"#', $html, $prop);
        }
        foreach ([
            'twitter:card' => 'summary_large_image', 'twitter:title' => $og, 'twitter:description' => $desc, 'twitter:image' => $img,
        ] as $name => $content) {
            $this->assertMatchesRegularExpression('#<meta name="'.preg_quote($name, '#').'"\s+content="'.preg_quote(e($content), '#').'"#', $html, $name);
        }
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_characterization_unknown_or_hidden_vehicles_are_404(): void
    {
        $v = $this->fullVehicle();
        $hidden = $this->fullVehicle(['reference' => 'V3-2026-043', 'show_online' => false], false);

        $this->get(route('vehicles.details', ['brand' => 'bmw', 'model' => 'serie-3', 'id' => 'NAO-EXISTE']))->assertNotFound();
        $this->get(route('vehicles.details', ['brand' => 'audi', 'model' => 'serie-3', 'id' => $v->reference]))->assertNotFound();
        $this->get(route('vehicles.details', ['brand' => 'bmw', 'model' => 'x1', 'id' => $v->reference]))->assertNotFound();
        $this->get($this->url($hidden))->assertNotFound();
    }

    // ── Página nova ────────────────────────────────────────────────────────

    /** Chaves do validate() de ContactController::send, copiadas à letra (ver o teste seguinte). */
    private const VALIDATED = ['name', 'phone', 'email', 'message', 'url'];

    private function contactForm(string $html): string
    {
        preg_match('#<form[^>]*data-vd-contact[^>]*>.*?</form>#s', $html, $m);
        $this->assertNotEmpty($m, 'Formulário de contacto em falta');

        return $m[0];
    }

    public function test_detail_is_one_responsive_view_on_the_new_layout(): void
    {
        $html = $this->page($this->fullVehicle());

        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertMatchesRegularExpression('#<script src="[^"]*js/izzy-vehicle-detail\.js[^"]*" defer></script>#', $html);
        $this->assertStringNotContainsString('desktop-only', $html);
        $this->assertStringNotContainsString('mobile-only', $html);
        $this->assertStringNotContainsString('swiper', strtolower($html));
        $this->assertStringNotContainsString('jquery', strtolower($html));
        $this->assertStringNotContainsString('data-bs-toggle', $html);
        $this->assertStringNotContainsString('contactModal', $html);
        $this->assertStringNotContainsString('shareModal', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<h1 class="[^"]*iz-vd-title[^"]*">\s*BMW Série 3 320d Pack M\s*</h1>#', $html);
        $this->assertSame(1, substr_count($html, 'og:type'));
    }

    public function test_breadcrumb_and_back_link(): void
    {
        $main = $this->main($this->page($this->fullVehicle()));

        $this->assertStringContainsString('class="iz-breadcrumb', $main);
        $this->assertMatchesRegularExpression('#<span\s+aria-current="page"\s*>BMW Série 3 320d Pack M</span>#', $main);
        $this->assertStringContainsString('href="'.route('vehicles.list').'"', $main);
        $this->assertStringContainsString(e(__('vehicles.detail.cta.back')), $main);
    }

    public function test_gallery_lists_every_photo_with_the_first_eager(): void
    {
        $main = $this->main($this->page($this->fullVehicle()));

        preg_match_all('#<img [^>]*data-vd-photo[^>]*>#', $main, $imgs);
        $this->assertCount(2, $imgs[0]);
        $this->assertStringContainsString('src="'.asset('storage/vehicles/a.jpg').'"', $imgs[0][0]);
        $this->assertStringContainsString('loading="eager"', $imgs[0][0]);
        $this->assertStringContainsString('loading="lazy"', $imgs[0][1]);
        foreach ($imgs[0] as $img) {
            $this->assertMatchesRegularExpression('#width="\d+" height="\d+"#', $img);
            $this->assertMatchesRegularExpression('#alt="[^"]+"#', $img);
        }
        $this->assertStringContainsString('object-position: 30% 60%', $imgs[0][0]);
        // Sem JS cada fotografia abre em tamanho real
        $this->assertStringContainsString('href="'.asset('storage/vehicles/b.jpg').'"', $main);
        // Ampliação: <dialog> com controlos rotulados
        $this->assertMatchesRegularExpression('#<dialog[^>]*data-vd-lightbox#', $main);
        $this->assertStringContainsString(e(__('vehicles.detail.gallery.close')), $main);
    }

    public function test_vehicle_without_photos_shows_a_placeholder(): void
    {
        $v = $this->fullVehicle([], false);
        $main = $this->main($this->page($v));

        $this->assertStringNotContainsString('data-vd-photo', $main);
        $this->assertStringContainsString(e(__('vehicles.detail.gallery.no_photo')), $main);
        $this->assertStringNotContainsString('data-vd-lightbox', $main);
    }

    public function test_available_vehicle_shows_price_facts_and_equipment(): void
    {
        $v = $this->fullVehicle(['purchase_type' => 'Geral']);
        $main = $this->main($this->page($v));

        $this->assertStringContainsString(e(iz_money(27900.4)), $main);
        $this->assertStringContainsString(e(__('vehicles.detail.vat')), $main);
        $this->assertStringContainsString('2020', $main);
        $this->assertStringContainsString(e(__('vehicles.detail.facts.km_value', ['km' => iz_number(85000)])), $main);
        $this->assertStringContainsString('diesel', $main);
        // Sem atributos, potência e cilindrada vêm das colunas da viatura
        $this->assertStringContainsString(e(__('vehicles.detail.facts.power_value', ['value' => 190])), $main);
        $this->assertStringContainsString(e(__('vehicles.detail.facts.displacement_value', ['value' => 1995])), $main);
        $this->assertStringContainsString('href="#contacto"', $main);
    }

    public function test_price_not_shown_when_zero(): void
    {
        $main = $this->main($this->page($this->fullVehicle(['asking_price' => 0])));

        $this->assertStringNotContainsString('€', $main);
    }

    public static function statusCases(): array
    {
        return [['vendido'], ['reservado']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('statusCases')]
    public function test_sold_or_reserved_shows_status_hides_price_and_keeps_contact(string $status): void
    {
        $html = $this->page($this->fullVehicle(['status' => $status]));
        $main = $this->main($html);

        $this->assertStringContainsString('iz-vd-status--'.$status.'">'.__('vehicles.status.'.$status).'<', $main);
        $this->assertStringNotContainsString(e(iz_money(27900.4)), $main);
        $this->assertStringNotContainsString('27 900', $main);
        $this->contactForm($html);
        $this->assertStringContainsString('id="contacto"', $main);
    }

    public function test_validated_keys_list_matches_the_controller(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/Frontend/ContactController.php'));
        preg_match('#\$request->validate\(\[(.*?)\n        \]\);#s', $src, $block);
        preg_match_all("#^\s*'([a-z_\.\*]+)'\s*=>#m", $block[1], $keys);

        $this->assertEqualsCanonicalizing(self::VALIDATED, $keys[1]);
    }

    public function test_contact_form_posts_every_validated_field_with_honeypot(): void
    {
        $v = $this->fullVehicle();
        $form = $this->contactForm($this->page($v));

        $this->assertMatchesRegularExpression('#<form[^>]*action="'.preg_quote(route('contact.vehicle'), '#').'"#', $form);
        $this->assertMatchesRegularExpression('#<form[^>]*method="post"#i', $form);
        foreach (self::VALIDATED as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $form, "Campo $name em falta");
        }
        $this->assertMatchesRegularExpression('#<input type="hidden" name="url" value="'.preg_quote($this->url($v), '#').'">#', $form);
        $this->assertStringContainsString('name="_token"', $form);
        $this->assertStringContainsString('name="company_website"', $form);
        $this->assertStringContainsString('name="_form_started"', $form);
        // Rótulos ligados aos campos e obrigatórios como antes
        foreach (['name', 'phone', 'email', 'message'] as $name) {
            $this->assertStringContainsString('<label for="'.$name.'"', $form);
        }
        $this->assertMatchesRegularExpression('#<input type="text" name="name" id="name"[^>]*required#', $form);
        $this->assertMatchesRegularExpression('#<input type="tel" name="phone" id="phone"[^>]*required#', $form);
        $this->assertMatchesRegularExpression('#<textarea name="message" id="message"[^>]*required#', $form);
        $this->assertDoesNotMatchRegularExpression('#<input type="email" name="email"[^>]*required#', $form);
        $this->assertStringContainsString('type="submit"', $form);
    }

    public function test_contact_post_without_js_returns_to_the_page_with_the_message(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $v = $this->fullVehicle();
        $url = $this->url($v);
        $this->get($url);

        $this->from($url)->post(route('contact.vehicle'), [
            'name' => 'Ana', 'phone' => '912345678', 'message' => 'Olá', 'url' => $url,
            'company_website' => '', '_form_started' => time() - 30,
        ])->assertRedirect($url);

        $main = $this->main($this->get($url)->assertOk()->getContent());
        $this->assertMatchesRegularExpression('#role="status"[^>]*>#', $main);
        $this->assertStringContainsString('O seu pedido foi enviado com sucesso!', $main);
    }

    public function test_validation_errors_are_shown_next_to_the_fields(): void
    {
        $v = $this->fullVehicle();
        $url = $this->url($v);
        $this->get($url);

        $this->from($url)->post(route('contact.vehicle'), [
            'name' => '', 'phone' => '', 'message' => '', 'url' => $url,
            'company_website' => '', '_form_started' => time() - 30,
        ])->assertRedirect($url)->assertSessionHasErrors(['name', 'phone', 'message']);

        $html = $this->get($url)->getContent();
        $form = $this->contactForm($html);
        $this->assertMatchesRegularExpression('#name="phone" id="phone"[^>]*aria-invalid="true"[^>]*aria-describedby="phone-error"#', $form);
        $this->assertStringContainsString('id="phone-error"', $form);
        $this->assertMatchesRegularExpression('#role="alert"[^>]*>\s*'.preg_quote(e(__('forms.status.check_fields')), '#').'#', $this->main($html));
    }

    public function test_rate_limit_message_is_shown_without_js(): void
    {
        $v = $this->fullVehicle();
        $url = $this->url($v);
        $msg = 'Enviou muitos pedidos seguidos. Aguarde alguns minutos e tente novamente, ou contacte-nos por telefone.';

        $html = $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['limite' => $msg]))])
            ->get($url)->getContent();

        $this->assertMatchesRegularExpression('#role="alert"[^>]*>[^<]*'.preg_quote($msg, '#').'#', $this->main($html));
    }

    public function test_whatsapp_link_uses_the_settings_number_and_the_reference(): void
    {
        $v = $this->fullVehicle();
        $main = $this->main($this->page($v));

        preg_match('#href="(https://wa\.me/351928459346\?text=[^"]+)"#', $main, $m);
        $this->assertNotEmpty($m);
        $text = rawurldecode(html_entity_decode(Str::after($m[1], 'text=')));
        $this->assertStringContainsString('BMW Série 3 320d Pack M', $text);
        $this->assertStringContainsString('(V3-2026-042)', $text);
        $this->assertStringContainsString($this->url($v), $text);
    }

    public function test_share_offers_links_that_work_without_js(): void
    {
        $v = $this->fullVehicle();
        $main = $this->main($this->page($v));

        $this->assertMatchesRegularExpression('#<div class="iz-vd-share" data-vd-share#', $main);
        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u='.urlencode($this->url($v)), $main);
        $this->assertStringContainsString('https://wa.me/?text=', $main);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*data-vd-copy[^>]*hidden#', $main);
    }

    public function test_related_vehicles_use_the_shared_card(): void
    {
        $v = $this->fullVehicle();
        $other = $this->fullVehicle(['reference' => 'V3-2026-050', 'brand' => 'Audi', 'model' => 'A3'], false);
        $main = $this->main($this->page($v));

        $this->assertStringContainsString(e(__('vehicles.detail.related.title')), $main);
        $this->assertSame(1, substr_count($main, 'class="iz-veh-card"'));
        $this->assertStringContainsString('href="'.$this->url($other).'"', $main);
    }

    public function test_long_title_wraps_inside_the_page(): void
    {
        $long = str_repeat('Versão Muito Comprida ', 6); // 132 caracteres
        $v = $this->fullVehicle(['version' => trim(substr($long, 0, 100))]);
        $html = $this->page($v);

        $this->assertMatchesRegularExpression('#<h1 class="[^"]*iz-vd-title[^"]*">#', $html);
        $this->assertGreaterThanOrEqual(110, mb_strlen(trim(strip_tags(Str::between($html, '<h1', '</h1>')), " \n>\"")));
        $css = file_get_contents(public_path('css/izzy.css'));
        $this->assertMatchesRegularExpression('#\.iz-vd-title\s*\{[^}]*overflow-wrap:\s*anywhere#', $css);
    }

    public function test_old_partials_are_no_longer_included(): void
    {
        $src = file_get_contents(resource_path('views/frontend/vehicles-detail.blade.php'));

        foreach (['vehicles-detail-desktop', 'vehicles-detail-mobile', 'contact-modal', 'share-modal', 'swiper-css'] as $partial) {
            $this->assertStringNotContainsString($partial, $src);
        }
    }

    public function test_existing_specs_rule_for_displacement_is_kept(): void
    {
        $main = $this->main($this->page($this->fullVehicle(['fuel' => 'Elétrico', 'cylinder_capacity' => null])));

        $this->assertStringNotContainsString(__('vehicles.detail.facts.displacement'), $main);
        $this->assertStringContainsString(__('vehicles.detail.facts.range'), $main);
    }

    public function test_phone_input_has_no_maxlength(): void
    {
        // "+351 912 345 678" tem 16 caracteres: um maxlength cortaria o número sem aviso (o modal antigo não tinha).
        $form = $this->contactForm($this->page($this->fullVehicle()));

        preg_match('#<input type="tel" name="phone"[^>]*>#', $form, $m);
        $this->assertNotEmpty($m);
        $this->assertStringNotContainsString('maxlength', $m[0]);
    }

    public function test_gallery_has_visible_keyboard_focus_rules(): void
    {
        $css = file_get_contents(public_path('css/izzy.css'));

        // Foto: contorno por dentro (a faixa tem overflow) e anel branco para contraste sobre a imagem
        $this->assertMatchesRegularExpression('#\.iz-vd-gallery__open:focus-visible\s*\{[^}]*outline:\s*3px solid var\(--iz-accent\);[^}]*outline-offset:\s*-3px#', $css);
        $this->assertMatchesRegularExpression('#\.iz-vd-gallery__open:focus-visible::after\s*\{[^}]*border:\s*2px solid \#fff#', $css);
        // Miniatura: foco exterior, com folga no contentor para não ser cortado
        $this->assertMatchesRegularExpression('#\.iz-vd-gallery__thumb:focus-visible\s*\{[^}]*outline:\s*var\(--iz-focus\);[^}]*outline-offset:\s*2px#', $css);
        $this->assertMatchesRegularExpression('#\.iz-vd-gallery__thumbs\s*\{[^}]*padding:\s*var\(--iz-s-1\)#', $css);
        // Estado atual é uma borda, distinto do contorno de foco; nenhum contorno transparente a anular o foco
        $this->assertMatchesRegularExpression('#\.iz-vd-gallery__thumb\[aria-current\]\s*\{[^}]*border-color:\s*var\(--iz-accent\)#', $css);
        $this->assertDoesNotMatchRegularExpression('#\.iz-vd-[a-z_-]+\s*\{[^}]*outline:\s*2px solid transparent#', $css);
        // Ampliação: anel branco sobre fundo escuro
        $this->assertMatchesRegularExpression('#\.iz-vd-lightbox :focus-visible\s*\{[^}]*outline-color:\s*\#fff#', $css);
    }
}
