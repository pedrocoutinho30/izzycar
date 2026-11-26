<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Notícias públicas (/noticias e /noticias/{slug}) no layout iz.
 * Os testes de caracterização (SEO e JSON-LD) foram escritos contra as páginas antigas
 * (news.blade.php e news-details.blade.php sobre o layout antigo) e têm de continuar a passar.
 */
class IzNewsTest extends TestCase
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
    }

    private function article(array $attrs = []): NewsArticle
    {
        return NewsArticle::create($attrs + [
            'title' => 'Como calcular o ISV de um carro importado',
            'slug' => 'como-calcular-isv',
            'subtitle' => '<p>Guia curto sobre o <strong>ISV</strong>.</p>',
            'content' => '<p>Corpo do artigo.</p>',
            'status' => 'Publicado',
            'published_at' => Carbon::parse('2026-03-10 09:30:00'),
            'cover_image' => 'news/capa.jpg',
            'seo_title' => 'ISV explicado',
            'seo_description' => 'Tudo o que precisa de saber sobre o ISV.',
            'seo_keywords' => 'isv, importação',
        ]);
    }

    private function article_url(NewsArticle $a): string
    {
        return route('frontend.news-details', $a->slug);
    }

    private function list(): string
    {
        return $this->get(route('frontend.news'))->assertOk()->getContent();
    }

    private function show(NewsArticle $a): string
    {
        return $this->get($this->article_url($a))->assertOk()->getContent();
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

    private function meta(string $html, string $attr, string $key, string $expected): void
    {
        $this->assertMatchesRegularExpression(
            '#<meta '.$attr.'="'.preg_quote($key, '#').'"\s+content="'.preg_quote(e($expected), '#').'"#',
            $html,
            $key
        );
    }

    /** O asset() devolve um caminho relativo no ambiente de testes (APP_URL de túnel); a página nova torna-o absoluto com url(). */
    private function imageMeta(string $html, string $attr, string $key, string $expected): void
    {
        $path = parse_url($expected, PHP_URL_PATH);
        $this->assertMatchesRegularExpression(
            '#<meta '.$attr.'="'.preg_quote($key, '#').'"\s+content="(https?://[^"/]+)?'.preg_quote($path, '#').'"#',
            $html,
            $key
        );
    }

    // ── Caracterização: lista ──────────────────────────────────────────────

    public function test_characterization_list_seo_is_unchanged(): void
    {
        $this->article();
        $html = $this->list();
        $url = route('frontend.news');
        $desc = 'Guias práticos, análises de ISV e as últimas novidades do mercado automóvel europeu. Tudo sobre importação de carros para Portugal.';
        $img = 'https://izzycar.pt/storage/photos/1/seo/noticias.png';

        $this->assertStringContainsString('<title>Notícias sobre Importação Automóvel em Portugal | Izzycar</title>', $html);
        $this->meta($html, 'name', 'description', $desc);
        $this->meta($html, 'name', 'keywords', 'notícias automóveis, importação automóvel, ISV Portugal, mercado automóvel, carros importados, guia importação, ISV 2025');
        $this->assertMatchesRegularExpression('#<link rel="canonical" href="'.preg_quote($url, '#').'"#', $html);
        $this->meta($html, 'property', 'og:title', 'Notícias sobre Importação Automóvel | Izzycar');
        $this->meta($html, 'property', 'og:description', 'Guias práticos e análises sobre importação de carros e ISV em Portugal.');
        $this->meta($html, 'property', 'og:image', $img);
        $this->meta($html, 'property', 'og:url', $url);
        $this->meta($html, 'property', 'og:type', 'website');
        $this->meta($html, 'name', 'twitter:card', 'summary_large_image');
        $this->meta($html, 'name', 'twitter:title', 'Notícias sobre Importação Automóvel em Portugal | Izzycar');
        $this->meta($html, 'name', 'twitter:description', $desc);
        $this->meta($html, 'name', 'twitter:image', $img);
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_characterization_list_json_ld_is_unchanged(): void
    {
        $a = $this->article(['title' => 'Primeiro artigo']);
        $b = $this->article(['title' => 'Segundo artigo', 'slug' => 'segundo', 'published_at' => Carbon::parse('2026-03-01')]);
        $blocks = $this->jsonLd($this->list());

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            'name' => 'Blog Izzycar — Importação Automóvel',
            'description' => 'Guias, análises e notícias sobre importação automóvel, ISV e mercado de carros em Portugal.',
            'url' => 'https://izzycar.pt/noticias',
            'publisher' => [
                '@type' => 'Organization', 'name' => 'Izzycar', 'url' => 'https://izzycar.pt',
                'logo' => ['@type' => 'ImageObject', 'url' => 'https://izzycar.pt/storage/settings/logo_redondo.png'],
            ],
        ], $this->block($blocks, 'Blog'));

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://izzycar.pt'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Guias & Notícias', 'item' => 'https://izzycar.pt/noticias'],
            ],
        ], $this->block($blocks, 'BreadcrumbList'));

        $list = $this->block($blocks, 'ItemList');
        $this->assertSame('Artigos Izzycar — Importação Automóvel', $list['name']);
        $this->assertSame('https://izzycar.pt/noticias', $list['url']);
        $this->assertSame([
            ['@type' => 'ListItem', 'position' => 1, 'url' => $this->article_url($a), 'name' => 'Primeiro artigo'],
            ['@type' => 'ListItem', 'position' => 2, 'url' => $this->article_url($b), 'name' => 'Segundo artigo'],
        ], $list['itemListElement']);
    }

    public function test_characterization_empty_list_has_no_item_list(): void
    {
        $blocks = $this->jsonLd($this->list());

        $this->assertNull($this->block($blocks, 'ItemList'));
        $this->assertNotNull($this->block($blocks, 'Blog'));
    }

    // ── Caracterização: artigo ─────────────────────────────────────────────

    public function test_characterization_article_seo_is_unchanged(): void
    {
        $a = $this->article();
        $html = $this->show($a);
        $url = $this->article_url($a);
        $desc = 'Tudo o que precisa de saber sobre o ISV.';
        $img = asset('storage/news/capa.jpg');

        $this->assertStringContainsString('<title>ISV explicado | Izzycar</title>', $html);
        $this->meta($html, 'name', 'description', $desc);
        $this->meta($html, 'name', 'keywords', 'isv, importação');
        $this->assertMatchesRegularExpression('#<link rel="canonical" href="'.preg_quote($url, '#').'"#', $html);
        $this->meta($html, 'property', 'og:title', 'ISV explicado');
        $this->meta($html, 'property', 'og:description', $desc);
        $this->imageMeta($html, 'property', 'og:image', $img);
        $this->meta($html, 'property', 'og:url', $url);
        $this->meta($html, 'property', 'og:type', 'article');
        $this->meta($html, 'name', 'twitter:card', 'summary_large_image');
        $this->meta($html, 'name', 'twitter:title', 'ISV explicado | Izzycar');
        $this->meta($html, 'name', 'twitter:description', $desc);
        $this->imageMeta($html, 'name', 'twitter:image', $img);
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_characterization_article_without_seo_fields_falls_back_to_the_title(): void
    {
        $a = $this->article(['seo_title' => null, 'seo_description' => null, 'seo_keywords' => null, 'cover_image' => null]);
        $html = $this->show($a);

        $this->assertStringContainsString('<title>Como calcular o ISV de um carro importado | Izzycar</title>', $html);
        $this->meta($html, 'property', 'og:title', 'Como calcular o ISV de um carro importado');
    }

    public function test_characterization_article_json_ld_is_unchanged(): void
    {
        $a = $this->article(['title' => 'ISV & "custos" <b>2026</b>']);
        $url = $this->article_url($a);
        $blocks = $this->jsonLd($this->show($a));
        $a->refresh();

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => 'ISV & "custos" <b>2026</b>',
            'description' => 'Tudo o que precisa de saber sobre o ISV.',
            'image' => ['@type' => 'ImageObject', 'url' => url(asset('storage/news/capa.jpg')), 'width' => 1200, 'height' => 630], // URL absoluto (Task 4 SEO)
            'datePublished' => $a->published_at->toIso8601String(),
            'dateModified' => $a->updated_at->toIso8601String(),
            'author' => ['@type' => 'Organization', 'name' => 'Izzycar', 'url' => 'https://izzycar.pt'],
            'publisher' => [
                '@type' => 'Organization', 'name' => 'Izzycar', 'url' => 'https://izzycar.pt',
                'logo' => ['@type' => 'ImageObject', 'url' => 'https://izzycar.pt/storage/settings/logo_redondo.png', 'width' => 192, 'height' => 192],
            ],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        ], $this->block($blocks, 'Article'));
        $this->assertStringStartsWith('2026-03-10T09:30:00', $a->published_at->toIso8601String());

        $this->assertSame([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://izzycar.pt'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Guias & Notícias', 'item' => 'https://izzycar.pt/noticias'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'ISV & "custos" <b>2026</b>', 'item' => $url],
            ],
        ], $this->block($blocks, 'BreadcrumbList'));
    }

    public function test_characterization_article_json_ld_fallbacks(): void
    {
        $a = $this->article(['seo_description' => null, 'cover_image' => null]);
        $article = $this->block($this->jsonLd($this->show($a)), 'Article');

        $this->assertSame('Guia curto sobre o ISV.', $article['description']);
        // Sem capa: o logótipo, com URL absoluto e sem as medidas 1200x630 (falsas para o logótipo) (Task 4 SEO)
        $this->assertSame(['@type' => 'ImageObject', 'url' => url(asset('img/logo-simples.png'))], $article['image']);
    }

    public function test_characterization_unknown_and_unpublished_slugs_are_404(): void
    {
        $this->article();
        $draft = $this->article(['slug' => 'rascunho', 'status' => 'Rascunho']);

        $this->get(route('frontend.news-details', 'nao-existe'))->assertNotFound();
        $this->get($this->article_url($draft))->assertNotFound();
    }

    public function test_characterization_article_body_is_sanitized(): void
    {
        $a = $this->article(['content' => '<p>Texto</p><script>alert(1)</script><iframe src="https://evil.test"></iframe>']);
        $html = $this->show($a);

        $this->assertStringContainsString('Texto', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringNotContainsString('evil.test', $html);
    }

    // ── Páginas novas ──────────────────────────────────────────────────────

    public function test_list_renders_cards_with_one_h1_and_no_desktop_mobile_variants(): void
    {
        $a = $this->article();
        $b = $this->article(['title' => 'Segundo artigo', 'slug' => 'segundo', 'cover_image' => null, 'published_at' => Carbon::parse('2026-03-01')]);
        $html = $this->list();
        $main = $this->main($html);

        $this->assertSame(1, substr_count($main, '<h1'));
        $this->assertStringContainsString('Tudo sobre o mercado automóvel', $main);
        $this->assertSame(2, substr_count($main, 'class="iz-news-card"'));
        $this->assertStringContainsString('href="'.$this->article_url($a).'"', $main);
        $this->assertStringContainsString('href="'.$this->article_url($b).'"', $main);
        $this->assertMatchesRegularExpression('#<img src="[^"]*news/capa\.jpg" alt="Como calcular o ISV de um carro importado" width="640" height="360" loading="lazy"#', $main);
        $this->assertStringContainsString('<time datetime="2026-03-10">10 mar. 2026</time>', $main);
        $this->assertStringContainsString('1 min de leitura', $main);
        $this->assertStringNotContainsString('desktop-only', $html);
        $this->assertStringNotContainsString('mobile-only', $html);
        $this->assertStringNotContainsString('jquery', $html);
    }

    public function test_list_card_without_date_does_not_crash_and_decodes_the_excerpt(): void
    {
        $this->article(['published_at' => null, 'subtitle' => '<p>ISV &amp; IUC <b>2026</b></p>']);
        $main = $this->main($this->list());

        $this->assertStringNotContainsString('<time', Str::before($main, 'iz-news-card__title'));
        $this->assertStringContainsString('ISV &amp; IUC 2026', $main);
        $this->assertStringNotContainsString('&amp;amp;', $main);
    }

    public function test_empty_list_renders_the_empty_state(): void
    {
        $main = $this->main($this->list());

        $this->assertSame(1, substr_count($main, '<h1'));
        $this->assertStringContainsString('Ainda não há artigos publicados.', $main);
        $this->assertStringNotContainsString('iz-news-card', $main);
    }

    public function test_list_json_ld_is_valid_with_special_characters_in_titles(): void
    {
        $this->article(['title' => 'ISV & "custos" 2026']);
        $item = $this->block($this->jsonLd($this->list()), 'ItemList');

        $this->assertSame('ISV & "custos" 2026', $item['itemListElement'][0]['name']);
    }

    public function test_article_renders_one_article_one_h1_and_a_guarded_date(): void
    {
        $a = $this->article();
        $html = $this->show($a);
        $main = $this->main($html);

        $this->assertSame(1, substr_count($main, '<article'));
        $this->assertSame(1, substr_count($main, '<h1'));
        $this->assertStringContainsString('<time datetime="2026-03-10">10 março 2026</time>', $main);
        $this->assertMatchesRegularExpression('#<img src="[^"]*news/capa\.jpg" alt="Como calcular o ISV de um carro importado" width="1200" height="630"#', $main);
        $this->assertStringContainsString('class="iz-prose iz-news-article__body"', $main);
        $this->assertStringContainsString('Corpo do artigo.', $main);
        $this->assertStringNotContainsString('desktop-only', $html);
        $this->assertStringNotContainsString('mobile-only', $html);
        $this->assertStringNotContainsString('jquery', $html);
        $this->assertStringContainsString('js/izzy-news.js', $html);
    }

    public function test_article_without_published_at_does_not_crash(): void
    {
        $a = $this->article(['published_at' => null]);
        $html = $this->show($a);

        $this->assertStringNotContainsString('<time', $this->main($html));
        $article = $this->block($this->jsonLd($html), 'Article');
        $this->assertNotEmpty($article['datePublished']);
    }

    public function test_article_without_cover_renders_no_hero_image(): void
    {
        $a = $this->article(['cover_image' => null]);

        $this->assertStringNotContainsString('iz-news-article__figure', $this->show($a));
    }

    public function test_body_with_long_html_wide_image_and_h1_is_prose_with_a_single_h1(): void
    {
        $body = '<h1>Título dentro do corpo</h1><p>'.str_repeat('palavra ', 400).'</p>'
            .'<img src="https://example.com/larga.jpg" width="3000" height="1200" alt="Larga">'
            .'<table><tr><td>a</td><td>b</td></tr></table><ul><li>um</li></ul><blockquote>citação</blockquote>';
        $a = $this->article(['content' => $body, 'subtitle' => '<h1>Subtítulo</h1>', 'summary' => '<h1>Resumo</h1><p>Texto</p>']);
        $main = $this->main($this->show($a));

        $this->assertSame(1, substr_count($main, '<h1'));
        $this->assertStringContainsString('<h2>Título dentro do corpo</h2>', $main);
        $this->assertStringContainsString('<h2>Subtítulo</h2>', $main);
        $this->assertStringContainsString('<h2>Resumo</h2>', $main);
        $this->assertStringContainsString('<img src="https://example.com/larga.jpg"', $main);
        $this->assertStringContainsString('iz-prose iz-news-article__body', $main);

        $css = file_get_contents(public_path('css/izzy.css'));
        $this->assertMatchesRegularExpression('#\.iz-prose img[^{]*\{[^}]*max-width:\s*100%#', $css);
        $this->assertMatchesRegularExpression('#\.iz-prose table\s*\{[^}]*overflow-x:\s*auto#', $css);
        $this->assertMatchesRegularExpression('#\.iz-prose\s*\{[^}]*max-width:\s*var\(--iz-measure\)#', $css);
        $this->assertStringContainsString('--iz-measure: 65ch', $css);
    }

    public function test_gallery_summary_share_and_cta_render(): void
    {
        $a = $this->article(['gallery' => ['news/g1.jpg', 'news/g2.jpg'], 'summary' => '<p>Resumo curto</p>']);
        $main = $this->main($this->show($a));

        $this->assertSame(1, substr_count($main, 'class="iz-news-gallery__grid"'));
        $this->assertSame(4, substr_count($main, 'news/g1.jpg') + substr_count($main, 'news/g2.jpg'));
        $this->assertStringContainsString('Resumo curto', $main);
        $this->assertStringContainsString('https://wa.me/?text='.rawurlencode($a->title.' — '.$this->article_url($a)), $main);
        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u='.urlencode($this->article_url($a)), $main);
        $this->assertStringContainsString('data-news-copy hidden', $main);
        $this->assertStringContainsString('href="'.route('frontend.form-import').'"', $main);
        $this->assertStringContainsString('href="'.route('frontend.cost-simulator').'"', $main);
    }

    public function test_article_shows_services_and_only_available_vehicles(): void
    {
        $a = $this->article();
        \App\Models\V3Vehicle::create(['reference' => \App\Models\V3Vehicle::generateReference(), 'brand' => 'Porsche', 'model' => 'Taycan', 'show_online' => true, 'status' => 'em_stock']);
        \App\Models\V3Vehicle::create(['reference' => \App\Models\V3Vehicle::generateReference(), 'brand' => 'Vendido', 'model' => 'Modelo', 'show_online' => true, 'status' => 'vendido']);
        \App\Models\V3Vehicle::create(['reference' => \App\Models\V3Vehicle::generateReference(), 'brand' => 'Oculto', 'model' => 'Modelo', 'show_online' => false, 'status' => 'em_stock']);

        $main = $this->main($this->show($a));

        $this->assertStringContainsString(e(__('news.article.vehicles.title')), $main);
        $this->assertStringContainsString('Porsche', $main);
        $this->assertStringNotContainsString('Vendido Modelo', $main);
        $this->assertStringNotContainsString('Oculto', $main);
        $this->assertStringContainsString(e(__('news.article.services.title')), $main);
        $this->assertStringContainsString('href="'.route('frontend.import').'"', $main);
        $this->assertStringContainsString('href="'.route('frontend.legalization').'"', $main);
    }

    public function test_article_hides_vehicles_block_without_available_vehicles(): void
    {
        $main = $this->main($this->show($this->article()));

        $this->assertStringNotContainsString(e(__('news.article.vehicles.title')), $main);
        $this->assertStringContainsString(e(__('news.article.services.title')), $main);
    }

    public function test_recent_news_excludes_the_current_article_and_is_limited_to_three(): void
    {
        $current = $this->article();
        foreach (range(1, 4) as $i) {
            $this->article(['title' => "Recente $i", 'slug' => "recente-$i", 'published_at' => Carbon::parse("2026-02-0$i")]);
        }
        $main = $this->main($this->show($current));
        $recent = Str::after($main, 'iz-news-recent');

        $this->assertSame(3, substr_count($recent, 'class="iz-news-card"'));
        $this->assertStringNotContainsString('href="'.$this->article_url($current).'"', $recent);
        $this->assertStringContainsString('Recente 4', $recent);
        $this->assertStringNotContainsString('Recente 1', $recent);
    }

    public function test_article_has_the_breadcrumb_nav(): void
    {
        $main = $this->main($this->show($this->article()));

        $this->assertStringContainsString('class="iz-breadcrumb', $main);
        $this->assertStringContainsString('aria-current="page"', $main);
        $this->assertStringContainsString('href="'.route('frontend.news').'"', $main);
    }

    public function test_news_views_no_longer_include_the_desktop_mobile_partials(): void
    {
        foreach (['news', 'news-details'] as $view) {
            $source = file_get_contents(resource_path("views/frontend/$view.blade.php"));
            $this->assertStringNotContainsString('news-desktop', $source);
            $this->assertStringNotContainsString('news-mobile', $source);
            $this->assertStringNotContainsString('frontend.partials.layout', $source);
        }
    }
}

