<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Models\V3Vehicle;
use App\Support\Locale;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Sitemap dinâmico: páginas públicas, viaturas online e notícias publicadas. */
class SitemapController extends Controller
{
    /** Rotas públicas estáticas incluídas no sitemap (retomas e venda ficam de fora até decisão do dono). */
    private const STATIC_ROUTES = [
        'frontend.home', 'vehicles.list', 'frontend.legalization', 'frontend.import',
        'frontend.consignment', 'frontend.news', 'frontend.cost-simulator',
        'frontend.form-import', 'frontend.privacy', 'frontend.terms',
    ];

    public function index()
    {
        $key = 'sitemap.xml.'.implode('-', Locale::enabled());
        $xml = Cache::remember($key, 3600, fn () => $this->build());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function build(): string
    {
        $entries = [];

        foreach (self::STATIC_ROUTES as $name) {
            $entries[] = ['path' => route($name, [], false), 'lastmod' => null];
        }

        // Mesmo critério da página pública: show_online. Sem referência não há URL de detalhe
        // (route() lançaria exceção e deitaria abaixo o sitemap todo), por isso essas viaturas ficam de fora.
        V3Vehicle::query()->where('show_online', true)
            ->whereNotNull('reference')->where('reference', '!=', '')
            ->get(['brand', 'model', 'reference', 'updated_at'])->each(function ($v) use (&$entries) {
            $entries[] = [
                'path' => route('vehicles.details', [
                    'brand' => Str::slug($v->brand ?? ''),
                    'model' => Str::slug($v->model ?? ''),
                    'id' => $v->reference,
                ], false),
                'lastmod' => $v->updated_at,
            ];
        });

        NewsArticle::published()->get()->each(function ($n) use (&$entries) {
            $entries[] = [
                'path' => route('frontend.news-details', ['slug' => $n->slug], false),
                'lastmod' => $n->updated_at ?? $n->published_at,
            ];
        });

        $multi = Locale::isMultilingual();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
            .($multi ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '').'>'."\n";

        foreach ($entries as $e) {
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
                $xml .= "  </url>\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }
}
