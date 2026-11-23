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

    // ── Caracterização: lista ──────────────────────────────────────────────

    public function test_characterization_list_seo_is_unchanged(): void
    {
        $this->article();
        $html = $this->list();
        $url = route('frontend.news');
        $desc = 'Guias práticos, análises de ISV e as últimas novidades do mercado automóvel europeu. Tudo sobre importação de carros para Portugal.';
        $img = 'https://izzycar.pt/storage/photos/1/seo/noticias.png';

        $this->assertStringContainsString('<title>Notícias sobre Importação Automóvel em Portugal | Izzycar | Izzycar — Importação Automóvel Portugal</title>', $html);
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

        $this->assertStringContainsString('<title>ISV explicado | Izzycar — Importação Automóvel Portugal</title>', $html);
        $this->meta($html, 'name', 'description', $desc);
        $this->meta($html, 'name', 'keywords', 'isv, importação');
        $this->assertMatchesRegularExpression('#<link rel="canonical" href="'.preg_quote($url, '#').'"#', $html);
        $this->meta($html, 'property', 'og:title', 'ISV explicado');
        $this->meta($html, 'property', 'og:description', $desc);
        $this->meta($html, 'property', 'og:image', $img);
        $this->meta($html, 'property', 'og:url', $url);
        $this->meta($html, 'property', 'og:type', 'article');
        $this->meta($html, 'name', 'twitter:card', 'summary_large_image');
        $this->meta($html, 'name', 'twitter:title', 'ISV explicado');
        $this->meta($html, 'name', 'twitter:description', $desc);
        $this->meta($html, 'name', 'twitter:image', $img);
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_characterization_article_without_seo_fields_falls_back_to_the_title(): void
    {
        $a = $this->article(['seo_title' => null, 'seo_description' => null, 'seo_keywords' => null, 'cover_image' => null]);
        $html = $this->show($a);

        $this->assertStringContainsString('<title>Como calcular o ISV de um carro importado | Izzycar | Izzycar — Importação Automóvel Portugal</title>', $html);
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
            'image' => ['@type' => 'ImageObject', 'url' => asset('storage/news/capa.jpg'), 'width' => 1200, 'height' => 630],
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
        $this->assertSame(asset('img/logo-simples.png'), $article['image']['url']);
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
}
