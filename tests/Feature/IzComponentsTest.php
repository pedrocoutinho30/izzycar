<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Design system do site público: componentes <x-iz.*>. */
class IzComponentsTest extends TestCase
{
    public function test_button_with_href_renders_primary_link(): void
    {
        $html = Blade::render('<x-iz.button href="/importacao">Pedir proposta</x-iz.button>');

        $this->assertMatchesRegularExpression('/<a\s[^>]*class="iz-btn iz-btn--primary"/', $html);
        $this->assertStringContainsString('href="/importacao"', $html);
        $this->assertStringContainsString('Pedir proposta', $html);
    }

    public function test_button_without_href_is_a_button_with_variant_and_type(): void
    {
        $html = Blade::render('<x-iz.button variant="secondary" type="submit">Enviar</x-iz.button>');

        $this->assertMatchesRegularExpression('/<button\s[^>]*type="submit"/', $html);
        $this->assertStringContainsString('iz-btn--secondary', $html);
        $this->assertStringNotContainsString('<a ', $html);
    }

    public function test_field_with_error_links_label_and_error_to_control(): void
    {
        $html = Blade::render('<x-iz.field name="email" label="Email" error="X" type="email" />');

        $this->assertStringContainsString('<label for="email"', $html);
        $this->assertStringContainsString('id="email"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertMatchesRegularExpression('/id="email-error"[^>]*>\s*X\s*</', $html);
    }

    public function test_field_without_error_has_no_invalid_state_and_describes_hint(): void
    {
        $html = Blade::render('<x-iz.field name="phone" label="Telefone" hint="Com indicativo" />');

        $this->assertStringNotContainsString('aria-invalid', $html);
        $this->assertStringContainsString('aria-describedby="phone-hint"', $html);
        $this->assertStringContainsString('id="phone-hint"', $html);
    }

    public function test_control_in_field_slot_inherits_name_error_and_ids(): void
    {
        $html = Blade::render(
            '<x-iz.field name="buyer[type]" label="Tipo" error="Obrigatório">'
            .'<x-iz.select :options="[\'p\' => \'Particular\', \'e\' => \'Empresa\']" />'
            .'</x-iz.field>'
        );

        $this->assertStringContainsString('<label for="buyer-type"', $html);
        $this->assertMatchesRegularExpression('/<select\s[^>]*name="buyer\[type\]"/', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="buyer-type-error"', $html);
        $this->assertStringContainsString('>Particular</option>', $html);
    }

    public function test_checkbox_renders_label_and_error(): void
    {
        $html = Blade::render('<x-iz.checkbox name="data_processing_consent" value="1" error="Aceite">Li e aceito</x-iz.checkbox>');

        $this->assertMatchesRegularExpression('/<input\s[^>]*type="checkbox"/', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('Li e aceito', $html);
    }

    public function test_faq_renders_one_details_per_item_escaped(): void
    {
        $html = Blade::render('<x-iz.faq :items="$items" />', ['items' => [
            ['q' => 'Quanto tempo demora?', 'a' => 'Depende <b>da viatura</b>.'],
            ['q' => 'Tratam da legalização?', 'a' => 'Sim.'],
        ]]);

        $this->assertSame(2, substr_count($html, '<details'));
        $this->assertSame(2, substr_count($html, '<summary'));
        $this->assertStringContainsString('Quanto tempo demora?', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
    }

    public function test_unknown_icon_renders_nothing(): void
    {
        $this->assertSame('', trim(Blade::render('<x-iz.icon name="inexistente" />')));
    }

    public function test_known_icon_renders_decorative_svg(): void
    {
        foreach (['shield', 'route', 'file-check', 'car', 'phone', 'mail', 'arrow-right', 'check', 'menu', 'close', 'whatsapp', 'search'] as $name) {
            $html = Blade::render('<x-iz.icon :name="$n" />', ['n' => $name]);
            $this->assertStringContainsString('<svg', $html, $name);
            $this->assertStringContainsString('aria-hidden="true"', $html, $name);
        }
    }

    public function test_whatsapp_fab_builds_wa_me_link_with_digits_only(): void
    {
        $html = Blade::render('<x-iz.whatsapp-fab number="+351 912 345 678" message="Olá, Izzycar" />');

        $this->assertStringContainsString('href="https://wa.me/351912345678?text=Ol%C3%A1%2C%20Izzycar"', $html);
        $this->assertStringContainsString('aria-label=', $html);
    }

    public function test_form_steps_keeps_every_step_visible_without_js(): void
    {
        $html = Blade::render(
            '<x-iz.form-steps :steps="[\'Identificação\', \'Confirmação\']">'
            .'<fieldset class="iz-steps__panel" data-step="1"></fieldset>'
            .'<fieldset class="iz-steps__panel" data-step="2"></fieldset>'
            .'<x-slot:submit><x-iz.button type="submit">Enviar</x-iz.button></x-slot:submit>'
            .'</x-iz.form-steps>'
        );

        $this->assertStringContainsString('data-steps', $html);
        $this->assertStringNotContainsString('data-step="1" hidden', $html);
        $this->assertMatchesRegularExpression('/data-steps-next[^>]*hidden/', $html);
        $this->assertStringContainsString('Identificação', $html);
        $this->assertStringContainsString('Enviar', $html);
    }

    public function test_form_steps_server_error_on_later_step_is_marked_for_js_to_open(): void
    {
        // Erro de validação do servidor no passo 2: o markup marca o campo com aria-invalid
        // dentro do painel 2, nenhum painel vem escondido, e o izzy.js abre o painel que o contém.
        $html = Blade::render(
            '<x-iz.form-steps :steps="[\'Um\', \'Dois\']">'
            .'<fieldset class="iz-steps__panel" data-step="1"><x-iz.field name="name" label="Nome" /></fieldset>'
            .'<fieldset class="iz-steps__panel" data-step="2"><x-iz.field name="email" label="Email" error="Inválido" /></fieldset>'
            .'</x-iz.form-steps>'
        );

        $panel2 = substr($html, strpos($html, 'data-step="2"'));
        $this->assertStringContainsString('aria-invalid="true"', $panel2);
        $this->assertStringNotContainsString('aria-invalid', substr($html, 0, strpos($html, 'data-step="2"')));
        $this->assertDoesNotMatchRegularExpression('/data-step="\d"[^>]*hidden/', $html);

        $js = file_get_contents(public_path('js/izzy.js'));
        $this->assertStringContainsString('[aria-invalid="true"]', substr($js, strpos($js, 'findIndex')));
        $this->assertStringContainsString('[data-has-error]', $js);
        $this->assertLessThanOrEqual(3584, strlen($js), 'izzy.js acima de 3.5 KB');
    }

    public function test_open_sans_and_montserrat_are_served_locally(): void
    {
        $css = file_get_contents(public_path('css/izzy.css'));

        foreach (['open-sans/open-sans-latin-400-normal', 'open-sans/open-sans-latin-600-normal', 'montserrat/montserrat-latin-600-normal', 'montserrat/montserrat-latin-700-normal'] as $font) {
            $this->assertStringContainsString("../fonts/{$font}.woff2", $css);
            $this->assertSame('wOF2', substr((string) file_get_contents(public_path("fonts/{$font}.woff2")), 0, 4), $font);
        }
    }

    public function test_breadcrumb_marks_last_item_as_current_page(): void
    {
        $html = Blade::render('<x-iz.breadcrumb :items="[[\'label\' => \'Início\', \'url\' => \'/\'], [\'label\' => \'Importação\']]" />');

        $this->assertStringContainsString('<nav', $html);
        $this->assertStringContainsString('href="/"', $html);
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*Importação/', $html);
    }

    public function test_section_heading_and_feature_compose(): void
    {
        $html = Blade::render(
            '<x-iz.section tone="soft" id="servicos">'
            .'<x-iz.heading eyebrow="Serviços" title="Tratamos de tudo" subtitle="Do anúncio à matrícula." as="h1" />'
            .'<x-iz.feature icon="shield" title="Legalização" text="Processo completo." />'
            .'<ol class="iz-step-list"><x-iz.step n="1" title="Pedido" text="Diga-nos o que procura." /></ol>'
            .'</x-iz.section>'
        );

        $this->assertMatchesRegularExpression('/<section\s[^>]*id="servicos"/', $html);
        $this->assertStringContainsString('iz-section--soft', $html);
        $this->assertMatchesRegularExpression('/<h1[^>]*>\s*Tratamos de tudo/', $html);
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('Pedido', $html);
    }

    public function test_styleguide_view_renders_every_component(): void
    {
        $html = view('dev.iz-styleguide')->render();

        $this->assertStringContainsString('css/izzy.css', $html);
        $this->assertStringContainsString('js/izzy.js', $html);
    }

    public function test_styleguide_route_is_not_registered_outside_local(): void
    {
        $this->assertFalse(Route::has('frontend.iz-styleguide'));
    }
}
