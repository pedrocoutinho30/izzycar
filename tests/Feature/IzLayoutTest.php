<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Layout novo do site público (layouts.iz): header, menu móvel, rodapé, consentimento. */
class IzLayoutTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private const PAGE = "@extends('layouts.iz')\n@section('title', 'Teste')\n@section('content')<h1>Conteúdo de teste</h1>@endsection";

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $values = [
            'phone' => '+351 912 345 678',
            'email' => 'geral@exemplo.pt',
            'address' => 'Rua de Teste, Porto',
            'facebook' => 'https://www.facebook.com/exemplo',
            'insta' => 'https://www.instagram.com/exemplo/',
            'logo' => 'settings/logo.png',
        ];
        foreach ($values as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }

        Route::middleware('web')->get('/_iz-layout-teste', fn () => Blade::render(self::PAGE))->name('iz.layout-teste');
        Route::middleware('web')->get('/_iz-layout-overlay', fn () => Blade::render(
            "@extends('layouts.iz')\n@section('header', 'overlay')\n@section('content')<p>x</p>@endsection"
        ));
        Route::middleware('web')->get('/_iz-layout-sem-nome', fn () => Blade::render(self::PAGE));
    }

    private function page(string $uri = '/_iz-layout-teste'): string
    {
        return $this->get($uri)->assertOk()->getContent();
    }

    public function test_html_lang_comes_from_the_locale_regional_code(): void
    {
        $this->assertStringContainsString('<html lang="pt-PT">', $this->page());
    }

    /** Links do menu, com os sub-menus planos. */
    private function navLinks(): array
    {
        $out = [];
        foreach (trans('nav.items') as $item) {
            foreach ($item['children'] ?? [$item] as $link) {
                $out[] = $link;
            }
        }

        return $out;
    }

    public function test_header_has_the_menu_items_with_a_simulators_dropdown_and_the_cta(): void
    {
        $html = $this->page();

        $items = trans('nav.items');
        $this->assertIsArray($items);
        $this->assertCount(5, $items);
        $this->assertSame(['Importação', 'Legalização', 'Viaturas', 'Simuladores', 'Notícias'], array_column($items, 'label'));
        $this->assertSame(
            ['frontend.cost-simulator', 'frontend.ev-simulator'],
            array_column($items[3]['children'], 'route')
        );

        preg_match('#<header\b.*?</header>#s', $html, $m);
        $header = $m[0] ?? '';
        $this->assertNotSame('', $header, 'Falta o <header>.');
        foreach ($this->navLinks() as $item) {
            $this->assertStringContainsString('href="'.localized_route($item['route']).'"', $header);
            $this->assertStringContainsString('>'.e($item['label']).'<', $header);
        }

        $this->assertSame('Pedir proposta', __('nav.cta.label'));
        $this->assertMatchesRegularExpression(
            '#<a href="'.preg_quote(localized_route('frontend.form-import'), '#').'"[^>]*>\s*Pedir proposta#',
            $header
        );
    }

    public function test_mobile_menu_works_without_js_and_has_a_close_control(): void
    {
        $html = $this->page();

        // Sem JS: o botão é um link para #iz-menu e o CSS abre o menu com :target
        $this->assertMatchesRegularExpression('#<a href="\#iz-menu"[^>]*data-menu-toggle[^>]*aria-controls="iz-menu"[^>]*aria-expanded="false"#', $html);
        $this->assertMatchesRegularExpression('#<div id="iz-menu" class="iz-menu"[^>]*role="dialog"[^>]*aria-modal="true"#', $html);
        $this->assertStringContainsString('data-menu-close', $html);

        preg_match('#<div id="iz-menu".*?</nav>#s', $html, $m);
        foreach ($this->navLinks() as $item) {
            $this->assertStringContainsString('href="'.localized_route($item['route']).'"', $m[0] ?? '');
        }

        // O menu é filho direto do <body> (para o JS tornar o resto inert)
        $this->assertDoesNotMatchRegularExpression('#<header\b[^>]*>(?:(?!</header>).)*id="iz-menu"#s', $html);
    }

    public function test_izzy_js_handles_menu_hash_on_load_inert_and_stays_within_budget(): void
    {
        $js = file_get_contents(public_path('js/izzy.js'));

        $this->assertLessThanOrEqual(3584, strlen($js), 'izzy.js acima de 3.5 KB');
        $this->assertStringContainsString('inert', $js);
        $this->assertStringContainsString('location.hash', $js);
        $this->assertStringContainsString('data-cookie-prefs', $js);

        // Com JS, o :target deixa de mandar no menu (evita o menu "preso" com #iz-menu na URL)
        $css = file_get_contents(public_path('css/izzy.css'));
        $this->assertStringContainsString('.iz-js .iz-menu:target:not(.is-open)', $css);
    }

    public function test_whatsapp_fab_uses_the_phone_from_settings(): void
    {
        $this->assertStringContainsString('https://wa.me/351912345678', $this->page());
    }

    public function test_layout_renders_without_contact_settings(): void
    {
        Setting::query()->delete();
        Cache::flush();

        $html = $this->page();

        $this->assertStringNotContainsString('wa.me/', $html);
        $this->assertStringNotContainsString('href="tel:', $html);
    }

    public function test_language_switcher_hidden_with_a_single_locale(): void
    {
        $this->assertStringNotContainsString('iz-language-switcher', $this->page());
    }

    public function test_language_switcher_shown_with_two_locales(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);

        $html = $this->page();

        $this->assertStringContainsString('iz-language-switcher', $html);
        $this->assertStringContainsString('href="'.url('/en/_iz-layout-teste').'"', $html);
        $this->assertStringContainsString('hreflang="en"', $html);
    }

    public function test_language_switcher_does_not_break_on_unnamed_routes(): void
    {
        config(['locales.enabled' => ['pt', 'en']]);

        $html = $this->page('/_iz-layout-sem-nome');

        $this->assertStringContainsString('href="'.url('/en/_iz-layout-sem-nome').'"', $html);
    }

    public function test_analytics_only_after_consent_like_the_legacy_layout(): void
    {
        $html = $this->page();

        $this->assertSame(0, substr_count($html, '<script async src="https://www.googletagmanager.com/gtag/js'));
        $this->assertSame(1, substr_count($html, "'G-0NT5HLTZ2J'"));
        $this->assertSame(2, substr_count($html, 'loadAnalytics();'));
        $this->assertStringContainsString('function loadAnalytics()', $html);
        $this->assertStringContainsString('static.hotjar.com', $html);

        // O aviso tem os ids de que o script depende, antes do script
        foreach (['id="cookieModal"', 'id="acceptAll"', 'id="rejectAll"'] as $id) {
            $this->assertLessThan(strpos($html, 'function loadAnalytics()'), strpos($html, $id), $id);
        }
    }

    public function test_jsonld_and_referral_capture_are_shared_with_the_legacy_layout(): void
    {
        $iz = $this->page();
        $legacy = $this->get(route('frontend.privacy'))->assertOk()->getContent();

        foreach ([$iz, $legacy] as $html) {
            $this->assertSame(1, substr_count($html, '"@type": "AutoDealer"'));
            $this->assertStringNotContainsString('"@@type"', $html);
            $this->assertStringContainsString('"telephone": "+351 912 345 678"', $html);
            $this->assertSame(1, substr_count($html, "const REF_COOKIE = 'angariador_ref';"));
            $this->assertSame(1, substr_count($html, 'function loadAnalytics()'));
        }

        foreach (['jsonld', 'analytics', 'referral'] as $partial) {
            $this->assertFileExists(resource_path("views/frontend/partials/iz/{$partial}.blade.php"));
        }
    }

    public function test_assets_are_local_and_deferred(): void
    {
        $html = $this->page();

        $this->assertMatchesRegularExpression('#<link rel="stylesheet" href="[^"]*css/izzy\.css[^"]*">#', $html);
        $this->assertMatchesRegularExpression('#<script src="[^"]*js/izzy\.js[^"]*" defer></script>#', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('jquery', $html);
        $this->assertStringNotContainsString('bootstrap', $html);
        $this->assertStringContainsString('<title>Teste', $html);
        $this->assertStringContainsString('Conteúdo de teste', $html);
        $this->assertMatchesRegularExpression('#<main id="conteudo"#', $html);
        $this->assertStringContainsString('href="#conteudo"', $html);
    }

    public function test_header_is_solid_by_default_and_overlay_when_the_page_asks(): void
    {
        $this->assertMatchesRegularExpression('#<header [^>]*data-header="solid"#', $this->page());
        $this->assertMatchesRegularExpression('#<header [^>]*data-header="overlay"#', $this->page('/_iz-layout-overlay'));
    }

    public function test_footer_has_services_company_and_contact_columns(): void
    {
        $html = $this->page();
        preg_match('#<footer\b.*?</footer>#s', $html, $m);
        $footer = $m[0] ?? '';
        $this->assertNotSame('', $footer, 'Falta o <footer>.');

        foreach (['frontend.privacy', 'frontend.terms'] as $name) {
            $this->assertStringContainsString('href="'.localized_route($name).'"', $footer, $name);
        }
        foreach (['frontend.trade-in', 'frontend.selling', 'frontend.consignment', 'public.angariador.landing'] as $name) {
            $this->assertStringNotContainsString('href="'.localized_route($name).'"', $footer, $name);
        }
        $this->assertStringContainsString('href="tel:+351912345678"', $footer);
        $this->assertStringContainsString('href="mailto:geral@exemplo.pt"', $footer);
        $this->assertStringContainsString('href="https://www.facebook.com/exemplo"', $footer);
        $this->assertStringContainsString('href="https://www.instagram.com/exemplo/"', $footer);
        $this->assertMatchesRegularExpression('#<a class="iz-footer__social-link" href="https://wa\.me/351912345678"[^>]*aria-label="WhatsApp"><svg#', $footer);
        $this->assertMatchesRegularExpression('#href="https://www\.facebook\.com/exemplo"[^>]*aria-label="Facebook"><svg#', $footer);
        $this->assertMatchesRegularExpression('#<a [^>]*data-cookie-prefs#', $footer);
        $this->assertSame(3, substr_count($footer, 'class="iz-footer__title"'));
    }

    public function test_nav_and_footer_copy_lives_in_lang_files(): void
    {
        foreach (['nav.label', 'nav.menu', 'nav.cta.label', 'footer.services', 'footer.company', 'footer.contact', 'footer.cookies', 'site.cookies.text', 'site.cookies.accept', 'site.cookies.reject'] as $key) {
            $this->assertNotSame($key, __($key), "Falta a chave {$key}");
        }
    }

    public function test_theme_color_is_the_brand_bronze(): void
    {
        $this->assertStringContainsString('<meta name="theme-color" content="#92642D">', $this->page());
    }

    public function test_header_menu_and_footer_show_the_logo_from_settings(): void
    {
        $html = $this->page();

        preg_match('#<header\b.*?</header>#s', $html, $h);
        preg_match('#<div id="iz-menu".*?</nav>#s', $html, $m);
        preg_match('#<footer\b.*?</footer>#s', $html, $f);
        foreach (['header' => $h[0] ?? '', 'menu' => $m[0] ?? '', 'footer' => $f[0] ?? ''] as $where => $part) {
            $this->assertMatchesRegularExpression(
                '#<img src="[^"]*storage/settings/logo\.png" alt="Izzycar" width="\d+" height="\d+"#',
                $part,
                "Falta o logótipo no {$where}"
            );
        }
        $this->assertSame('Izzycar', __('site.logo_alt'));
        $this->assertStringNotContainsString('filter:', file_get_contents(public_path('css/izzy.css')));
    }

    public function test_logo_falls_back_to_a_local_file_without_the_setting(): void
    {
        Setting::where('label', 'logo')->delete();
        Cache::flush();

        $html = $this->page();

        $this->assertMatchesRegularExpression('#<img src="[^"]*img/logo-transparente\.png" alt="Izzycar"#', $html);
        $this->assertStringNotContainsString('src="'.asset('storage/').'"', $html);
        $this->assertFileExists(public_path('img/logo-transparente.png'));
    }

    public function test_footer_has_the_newsletter_form_posting_to_the_legacy_endpoint(): void
    {
        $html = $this->page();
        preg_match('#<footer\b.*?</footer>#s', $html, $m);
        $footer = $m[0] ?? '';

        preg_match('#<form\b[^>]*id="izNewsletterForm".*?</form>#s', $footer, $f);
        $form = $f[0] ?? '';
        $this->assertNotSame('', $form, 'Falta o formulário da newsletter no rodapé.');
        $this->assertStringContainsString('action="'.route('newsletter.subscribe').'"', $form);
        $this->assertStringContainsString('method="post"', $form);
        $this->assertMatchesRegularExpression('#<input type="hidden" name="_token"#', $form);
        $this->assertMatchesRegularExpression('#<label for="iz-newsletter-email"[^>]*>#', $form);
        $this->assertMatchesRegularExpression('#<input [^>]*type="email"[^>]*name="email"[^>]*id="iz-newsletter-email"[^>]*required#', $form);
        $this->assertStringContainsString('name="company_website"', $form);
        $this->assertStringContainsString('name="_form_started"', $form);
        $this->assertMatchesRegularExpression('#id="izNewsletterStatus"[^>]*role="status"[^>]*aria-live="polite"#', $footer);

        // O script envia por fetch (JSON + CSRF), como o rodapé antigo
        $this->assertStringContainsString("'X-CSRF-TOKEN': formData.get('_token')", $html);
        $this->assertStringContainsString("'Accept': 'application/json'", $html);
        $this->assertStringContainsString(__('footer.newsletter.success'), $html);

        foreach (['newsletter.title', 'newsletter.text', 'newsletter.label', 'newsletter.submit', 'newsletter.success', 'newsletter.error'] as $key) {
            $this->assertNotSame('footer.'.$key, __('footer.'.$key));
        }
    }

    public function test_newsletter_form_fields_are_accepted_by_the_endpoint(): void
    {
        Mail::fake();

        $this->postJson(route('newsletter.subscribe'), [
            'email' => 'nova@example.com',
            'company_website' => '',
            '_form_started' => time() - 10,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('clients', ['email' => 'nova@example.com', 'lead_source' => 'newsletter_footer']);
    }
}
