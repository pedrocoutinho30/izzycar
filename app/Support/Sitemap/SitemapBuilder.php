<?php

namespace App\Support\Sitemap;

use App\Models\NewsArticle;
use App\Models\V3Vehicle;
use App\Support\Landings;
use App\Support\Locale;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Fonte única do sitemap: usada pelo SitemapController (/sitemap.xml) e pelo comando sitemap:generate.
 * Sem changefreq/priority (o Google ignora-os). Retomas e venda ficam de fora até decisão do dono.
 */
class SitemapBuilder
{
    /** Rotas públicas estáticas incluídas no sitemap. */
    public const STATIC_ROUTES = [
        'frontend.home', 'vehicles.list', 'frontend.legalization', 'frontend.import',
        'frontend.consignment', 'frontend.news', 'frontend.cost-simulator', 'frontend.ev-simulator',
        'frontend.form-import', 'frontend.legalization-form', 'frontend.privacy', 'frontend.terms',
    ];

    private const CACHE_TTL = 3600;

    public static function cacheKey(): string
    {
        // A flag das páginas de aterragem muda o conteúdo: chave própria para não servir um sitemap antigo.
        return 'sitemap.xml.'.implode('-', Locale::enabled()).(app(Landings::class)->enabled() ? '.landings' : '');
    }

    /**
     * Entradas na língua por omissão: [loc (absoluto), path (relativo), lastmod (Carbon|null), images (URLs absolutos)].
     *
     * @return array<int, array{loc: string, path: string, lastmod: ?\Carbon\CarbonInterface, images: array<int, string>}>
     */
    public function urls(): array
    {
        $entries = [];

        foreach (self::STATIC_ROUTES as $name) {
            $entries[] = $this->entry(route($name, [], false), null);
        }

        // Mesmo critério da página pública: show_online. Sem referência (ou marca/modelo) não há URL de detalhe
        // (route() lançaria exceção e deitaria abaixo o sitemap todo), por isso essas viaturas ficam de fora.
        V3Vehicle::query()->where('show_online', true)
            ->whereNotNull('reference')->where('reference', '!=', '')
            ->whereNotNull('brand')->where('brand', '!=', '')
            ->whereNotNull('model')->where('model', '!=', '')
            ->with('photos')
            ->get(['id', 'brand', 'model', 'reference', 'updated_at'])
            ->each(function (V3Vehicle $v) use (&$entries) {
                $brand = Str::slug($v->brand);
                $model = Str::slug($v->model);
                if ($brand === '' || $model === '') {
                    return;
                }
                $photos = $v->photos->sortByDesc(fn ($p) => (bool) $p->is_cover)->values();
                $entries[] = $this->entry(
                    route('vehicles.details', ['brand' => $brand, 'model' => $model, 'id' => $v->reference], false),
                    $v->updated_at,
                    $photos->filter(fn ($p) => ! empty($p->path))->map(fn ($p) => $this->imageUrl($p->path))->unique()->values()->all(),
                );
            });

        // Páginas de aterragem (fase B): só com SEO_LANDINGS_ENABLED e só as indexáveis.
        foreach (app(Landings::class)->sitemapPaths() as $path) {
            $entries[] = $this->entry($path, null);
        }

        NewsArticle::published()->get()->each(function (NewsArticle $n) use (&$entries) {
            $entries[] = $this->entry(
                route('frontend.news-details', ['slug' => $n->slug], false),
                $n->updated_at ?? $n->published_at,
            );
        });
        // Oportunidades de Importação: só as ativas (indisponíveis/expiradas ficam noindex) e com a funcionalidade ligada.
        if (\App\Services\ImportDealPricing::inMenu()) {
            $entries[] = $this->entry(route('frontend.import-deals.index', [], false), null);
            \App\Models\ImportDeal::live()->with('photos')->get()->each(function (\App\Models\ImportDeal $d) use (&$entries) {
                $entries[] = $this->entry(
                    route('frontend.import-deals.show', ['slug' => $d->slug], false),
                    $d->updated_at,
                    $d->photos->map(fn ($p) => $this->imageUrl($p->path))->unique()->values()->all(),
                );
            });
        }


        // Sem duplicados (mesmo loc).
        return collect($entries)->unique('loc')->values()->all();
    }

    /** XML completo (com hreflang só quando o site é multilingue). */
    public function xml(): string
    {
        $multi = Locale::isMultilingual();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
            .' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"'
            .($multi ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '').'>'."\n";

        foreach ($this->urls() as $e) {
            foreach ($multi ? Locale::enabled() : [Locale::defaultLocale()] as $loc) {
                $xml .= "  <url>\n    <loc>".e(locale_url($e['path'], $loc))."</loc>\n";
                if ($e['lastmod']) {
                    $xml .= '    <lastmod>'.$e['lastmod']->toAtomString()."</lastmod>\n";
                }
                if ($multi) {
                    foreach (Locale::enabled() as $alt) {
                        $xml .= '    <xhtml:link rel="alternate" hreflang="'.$alt.'" href="'.e(locale_url($e['path'], $alt))."\"/>\n";
                    }
                    $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="'.e(locale_url($e['path'], Locale::defaultLocale()))."\"/>\n";
                }
                foreach ($e['images'] as $img) {
                    $xml .= '    <image:image><image:loc>'.e($img)."</image:loc></image:image>\n";
                }
                $xml .= "  </url>\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }

    /** XML em cache durante 1 hora. */
    public function cached(): string
    {
        return Cache::remember(self::cacheKey(), self::CACHE_TTL, fn () => $this->xml());
    }

    /** Esquece a cache servida por /sitemap.xml (o próximo pedido HTTP reconstrói com o anfitrião real). */
    public function forget(): void
    {
        Cache::forget(self::cacheKey());
    }

    private function entry(string $path, $lastmod, array $images = []): array
    {
        return ['loc' => locale_url($path, Locale::defaultLocale()), 'path' => $path, 'lastmod' => $lastmod, 'images' => $images];
    }

    /**
     * Mesmo caminho que as views usam para as fotos (asset('storage/…')), mas absoluto: com ASSET_URL por omissão ('/')
     * o asset() devolve um caminho relativo, que não serve no sitemap. Segmentos codificados.
     */
    private function imageUrl(string $path): string
    {
        return url('storage/'.implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/')))));
    }
}
