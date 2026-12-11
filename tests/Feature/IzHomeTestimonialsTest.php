<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageType;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Testemunhos da home: cartões editoriais com texto original (só encurtado), autor, fonte, data e ligação ao Google. */
class IzHomeTestimonialsTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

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
        Page::create(['title' => 'Home', 'slug' => 'homepage', 'page_type_id' => $type->id]);

        config(['services.google.review_url' => null]);
    }

    private function review(array $attrs = []): Testimonial
    {
        return Testimonial::create($attrs + [
            'name' => 'Ana Silva', 'rating' => 5, 'comment' => 'Correu tudo bem.', 'origin' => 'google',
            'published' => true, 'review_date' => '2026-11-10',
        ]);
    }

    private function home(): string
    {
        return $this->get(route('frontend.home'))->assertOk()->getContent();
    }

    /** Só a secção dos testemunhos (vazio se não existir). */
    private function section(): string
    {
        $html = $this->home();
        if (! preg_match('#<section[^>]*iz-home-testimonials.*?</section>#s', $html, $m)) {
            return '';
        }

        return $m[0];
    }

    /** Cartões (<li class="iz-quote">…</li>) da secção. */
    private function cards(): array
    {
        preg_match_all('#<li class="iz-quote">.*?</li>#s', $this->section(), $m);

        return $m[0];
    }

    public function test_cards_use_figure_blockquote_and_figcaption_for_published_reviews_with_comment(): void
    {
        $this->review();
        $this->review(['name' => 'Sem Comentário', 'comment' => '   ']);
        $this->review(['name' => 'Oculto', 'published' => false]);

        $cards = $this->cards();

        $this->assertCount(1, $cards);
        $this->assertMatchesRegularExpression('#<figure class="iz-quote__figure">.*<blockquote class="iz-quote__text">\s*<p>Correu tudo bem\.</p>\s*</blockquote>.*<figcaption class="iz-quote__by">.*</figcaption>\s*</figure>#s', $cards[0]);
        $this->assertMatchesRegularExpression('#<span class="iz-quote__mark" aria-hidden="true">#', $cards[0]);
        $this->assertStringNotContainsString('Sem Comentário', $this->section());
        $this->assertStringNotContainsString('Oculto', $this->section());
    }

    public function test_avatar_shows_initials_from_the_real_name(): void
    {
        $this->review(['name' => 'Ana Silva', 'review_date' => '2026-11-04']);
        $this->review(['name' => 'joão', 'review_date' => '2026-11-03']);
        $this->review(['name' => 'Élio de Sá Ribeiro', 'review_date' => '2026-11-02']);
        $this->review(['name' => '😀 Inês Água', 'review_date' => '2026-11-01']);

        $html = $this->section();

        preg_match_all('#<span class="iz-quote__avatar" aria-hidden="true">([^<]*)</span>#u', $html, $m);
        $this->assertSame(['AS', 'J', 'ÉR', 'IÁ'], $m[1]);
        $this->assertStringNotContainsString("\u{FFFD}", $html);
    }

    public function test_blank_name_shows_neutral_label_without_avatar(): void
    {
        $this->review(['name' => '  ']);

        $card = $this->cards()[0];

        $this->assertStringContainsString('<span class="iz-quote__name">'.e(__('home.testimonials.anonymous')).'</span>', $card);
        $this->assertSame('Cliente', __('home.testimonials.anonymous'));
        $this->assertStringNotContainsString('iz-quote__avatar', $card);
    }

    /** A coluna rating é NOT NULL (omissão 5): "sem nota" é 0. */
    public function test_stars_follow_the_real_rating_and_are_absent_with_zero_rating(): void
    {
        $this->review(['name' => 'Com Nota', 'rating' => 4, 'review_date' => '2026-11-02']);
        $this->review(['name' => 'Sem Nota', 'rating' => 0, 'review_date' => '2026-11-01']);

        [$first, $second] = $this->cards();

        $this->assertStringContainsString('role="img" aria-label="'.e(__('home.testimonials.rating', ['rating' => 4])).'"', $first);
        $this->assertSame(4, substr_count($first, 'iz-stars__star is-on'));
        $this->assertStringNotContainsString('iz-stars', $second);
    }

    public function test_meta_line_shows_known_source_and_month_year_and_nothing_when_missing(): void
    {
        $this->review(['name' => 'Com Tudo', 'origin' => 'google', 'review_date' => '2026-11-10']);
        $this->review(['name' => 'Sem Nada', 'origin' => 'desconhecida', 'review_date' => null]);
        $this->review(['name' => 'Outro Sítio', 'origin' => 'outro', 'review_date' => null]);

        [$first, $second, $third] = $this->cards();

        $this->assertStringContainsString('<span class="iz-quote__source">Google</span>', $first);
        $this->assertMatchesRegularExpression('#<time datetime="2026-11">novembro de 2026</time>#', $first);
        $this->assertStringNotContainsString('iz-quote__meta', $second);
        $this->assertStringNotContainsString('<time', $second);
        $this->assertStringNotContainsString('iz-quote__meta', $third);
        $this->assertStringNotContainsString('iz-quote__source', $third);
    }

    public function test_long_comment_is_cut_at_a_word_boundary_multibyte_safe(): void
    {
        $words = 'Importação tranquila, comunicação clara e acompanhamento atencioso até à legalização da viatura;';
        $long = trim(str_repeat($words.' ', 6));
        $this->review(['comment' => $long]);

        preg_match('#<blockquote class="iz-quote__text">\s*<p>(.*?)</p>#su', $this->cards()[0], $m);
        $shown = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertTrue(mb_check_encoding($shown, 'UTF-8'));
        $this->assertStringNotContainsString("\u{FFFD}", $shown);
        $this->assertStringEndsWith('…', $shown);
        $this->assertLessThanOrEqual(321, mb_strlen($shown));
        $this->assertGreaterThan(250, mb_strlen($shown));

        $body = mb_substr($shown, 0, -1);
        $this->assertDoesNotMatchRegularExpression('/[\s,;:.]$/u', $body, 'sem espaço/pontuação antes das reticências');
        $this->assertStringStartsWith($body, $long, 'o texto mostrado é o início do original');
        $next = mb_substr($long, mb_strlen($body), 1);
        $this->assertMatchesRegularExpression('/^[\s,;:.]$/u', $next, 'o corte acontece no fim de uma palavra');
    }

    public function test_short_comment_is_shown_untouched_and_html_is_escaped(): void
    {
        $this->review(['name' => '<script>alert(1)</script>', 'comment' => 'Ótimo & rápido <script>alert(2)</script>']);

        $html = $this->section();

        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<p>Ótimo &amp; rápido &lt;script&gt;alert(2)&lt;/script&gt;</p>', $html);
    }

    public function test_long_comment_offers_see_more_with_the_full_text_and_short_one_does_not(): void
    {
        $longo = str_repeat('Excelente serviço, tudo muito bem explicado. ', 20) . 'FIM-DO-COMENTARIO';
        $this->review(['name' => 'Rui Longo', 'comment' => $longo]);
        $this->review(['name' => 'Ana Curta', 'comment' => 'Correu tudo bem.']);

        $html = $this->section();

        $this->assertSame(1, substr_count($html, 'data-review-more'));
        $this->assertSame(1, substr_count($html, 'data-review-full'));
        $this->assertStringContainsString('Ver mais', $html);
        // O texto completo vai escondido no cartão; o visível continua encurtado.
        $this->assertMatchesRegularExpression('#<div hidden data-review-full>[^<]*FIM-DO-COMENTARIO#', $html);
        $this->assertDoesNotMatchRegularExpression('#<p>[^<]*FIM-DO-COMENTARIO#', $html);
        $this->assertStringContainsString('js/izzy-reviews.js', $this->home());
    }

    public function test_page_without_long_comments_does_not_load_the_see_more_script(): void
    {
        $this->review();

        $this->assertStringNotContainsString('izzy-reviews.js', $this->home());
    }

    public function test_google_review_link_only_when_configured_with_a_valid_url(): void
    {
        $this->review();

        $this->assertStringNotContainsString(e(__('home.testimonials.leave_review')), $this->section());

        config(['services.google.review_url' => 'javascript:alert(1)']);
        $this->assertStringNotContainsString(e(__('home.testimonials.leave_review')), $this->section());

        config(['services.google.review_url' => 'https://g.page/r/exemplo/review']);
        $html = $this->section();
        $this->assertMatchesRegularExpression('#<a href="https://g\.page/r/exemplo/review"[^>]*target="_blank"[^>]*rel="noopener noreferrer"[^>]*>#', $html);
        $this->assertStringContainsString(e(__('home.testimonials.leave_review')), $html);
        $this->assertStringContainsString('<span class="iz-visually-hidden">'.e(__('home.testimonials.new_tab')).'</span>', $html);
        $this->assertSame('Deixar a sua opinião no Google', __('home.testimonials.leave_review'));
    }

    public function test_no_review_structured_data_even_with_the_visible_average(): void
    {
        $this->review(['rating' => 5]);
        $this->review(['name' => 'Rui Costa', 'rating' => 4]);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->home(), $m);

        foreach ($m[1] as $json) {
            $this->assertStringNotContainsStringIgnoringCase('aggregateRating', $json);
            $this->assertStringNotContainsStringIgnoringCase('"review"', $json);
            $this->assertStringNotContainsString('"Review"', $json);
        }
    }

    public function test_each_card_shows_its_score_out_of_5(): void
    {
        $this->review(['name' => 'Ana', 'rating' => 5]);
        $this->review(['name' => 'Rui', 'rating' => 4.5]);
        $this->review(['name' => 'Sem Nota', 'rating' => 0]);

        $section = $this->section();

        $this->assertStringContainsString('>5/5</span>', $section);
        $this->assertStringContainsString('>4,5/5</span>', $section);
        $this->assertSame(2, substr_count($section, 'data-review-rating'));
    }

    public function test_section_shows_the_average_of_rated_reviews_only(): void
    {
        $this->review(['rating' => 5]);
        $this->review(['name' => 'Rui Costa', 'rating' => 4]);
        $this->review(['name' => 'Sem Nota', 'rating' => 0]);
        $this->review(['name' => 'Oculta', 'rating' => 1, 'published' => false]);

        $section = $this->section();

        $this->assertStringContainsString('<strong aria-hidden="true">4,5/5</strong>', $section);
        $this->assertStringContainsString('avaliação média', $section);
        $this->assertStringContainsString('Avaliação média de 4,5 em 5 estrelas', $section);
    }

    public function test_average_is_hidden_when_no_review_has_a_rating(): void
    {
        $this->review(['rating' => 0]);

        $this->assertStringNotContainsString('avaliação média', $this->section());
    }

    public function test_section_absent_without_reviews_with_comments(): void
    {
        $this->review(['comment' => '']);

        $this->assertSame('', $this->section());
        $this->assertStringNotContainsString(e(__('home.testimonials.title')), $this->home());
    }

    public function test_track_is_keyboard_scrollable(): void
    {
        $this->review();

        $this->assertMatchesRegularExpression('#<ul class="iz-carousel__track iz-quotes" data-carousel-track tabindex="0">#', $this->section());
    }
}
