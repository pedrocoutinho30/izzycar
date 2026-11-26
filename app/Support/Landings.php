<?php

namespace App\Support;

use App\Models\V3Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Páginas de aterragem de SEO (config/seo_landings.php): países de origem (lista fechada, texto em
 * lang/pt/landings.php) e marcas (lista configurada + marcas com stock no site).
 *
 * "Stock" = mesmo critério da listagem pública (show_online) e só viaturas em_stock: uma página que diz
 * "disponíveis agora" não mostra reservadas nem vendidas. As consultas ficam em cache 10 minutos com
 * VehicleCache::key(), que é invalidada sempre que uma viatura muda.
 */
class Landings
{
    /** Só as colunas que o cartão usa das fotos (como VehiclesController). */
    private const COVER_PHOTO_RELATION = ['photos:id,v3_vehicle_id,path,is_cover,focal_x,focal_y,order_position'];

    public function enabled(): bool
    {
        return (bool) config('seo_landings.enabled', false);
    }

    /** @return list<string> slugs dos países de origem configurados que têm texto em lang/pt/landings.php */
    public function origins(): array
    {
        return array_values(array_filter(
            (array) config('seo_landings.origins', []),
            fn ($slug) => is_string($slug) && is_array(trans('landings.origins.'.$slug))
        ));
    }

    /** Texto do país de origem (lang/pt/landings.php) ou null se não estiver na lista fechada. */
    public function origin(string $slug): ?array
    {
        if (! in_array($slug, $this->origins(), true)) {
            return null;
        }

        return ['slug' => $slug] + trans('landings.origins.'.$slug);
    }

    /**
     * Marcas com stock: slug => [name, count]. O nome é o texto mais frequente da marca nas viaturas.
     *
     * @return array<string, array{name: string, names: list<string>, count: int}>
     */
    public function stockBrands(): array
    {
        return Cache::remember(VehicleCache::key('landing_brands'), $this->ttl(), function () {
            $out = [];
            $rows = V3Vehicle::query()->where('show_online', true)->where('status', 'em_stock')
                ->whereNotNull('brand')->where('brand', '!=', '')
                ->whereNotNull('reference')->where('reference', '!=', '')
                ->selectRaw('brand, count(*) as total')->groupBy('brand')->orderByDesc('total')->get();
            foreach ($rows as $row) {
                $slug = Str::slug((string) $row->brand);
                if ($slug === '') {
                    continue;
                }
                $out[$slug] ??= ['name' => trim((string) $row->brand), 'names' => [], 'count' => 0];
                $out[$slug]['names'][] = (string) $row->brand;
                $out[$slug]['count'] += (int) $row->total;
            }
            ksort($out);

            return $out;
        });
    }

    /**
     * Dados da página de uma marca, ou null (404) se a marca não estiver configurada nem tiver stock.
     *
     * @return array{slug: string, name: string, vehicles: Collection, models: list<array{name: string, url: string}>, indexable: bool}|null
     */
    public function brand(string $slug): ?array
    {
        $configured = (array) config('seo_landings.brands', []);
        $stock = $this->stockBrands()[$slug] ?? null;
        if ($stock === null && ! isset($configured[$slug])) {
            return null;
        }

        $vehicles = $stock ? $this->brandVehicles($slug, $stock['names']) : collect();
        $models = $vehicles->filter(fn ($v) => trim((string) $v->model) !== '')
            ->unique(fn ($v) => mb_strtolower(trim($v->model)))
            ->sortBy(fn ($v) => mb_strtolower(trim($v->model)))
            ->map(fn ($v) => ['name' => trim($v->model), 'url' => route('vehicles.list', ['brand' => $v->brand, 'model' => $v->model])])
            ->values()->all();

        return [
            'slug' => $slug,
            'name' => $stock['name'] ?? (string) $configured[$slug],
            'vehicles' => $vehicles,
            'models' => $models,
            'indexable' => $vehicles->count() >= $this->minStock(),
        ];
    }

    /** @return list<string> slugs das marcas indexáveis (sitemap e ligações a partir da listagem) */
    public function indexableBrands(): array
    {
        return array_keys(array_filter($this->stockBrands(), fn ($b) => $b['count'] >= $this->minStock()));
    }

    /** Ligações para os países de origem (vazio com a flag desligada). */
    public function originLinks(): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return array_map(fn ($slug) => [
            'href' => route('frontend.landing.origin', $slug),
            'label' => __('landings.origins.'.$slug.'.h1'),
        ], $this->origins());
    }

    /** Ligações para as marcas indexáveis (vazio com a flag desligada). */
    public function brandLinks(): array
    {
        if (! $this->enabled()) {
            return [];
        }
        $brands = $this->stockBrands();

        return array_map(fn ($slug) => [
            'href' => route('frontend.landing.brand', $slug),
            'label' => __('landings.brand.h1', ['brand' => $brands[$slug]['name']]),
        ], $this->indexableBrands());
    }

    /** Caminhos relativos para o sitemap: só com a flag ligada e só páginas indexáveis. */
    public function sitemapPaths(): array
    {
        if (! $this->enabled()) {
            return [];
        }
        $paths = array_map(fn ($slug) => route('frontend.landing.origin', $slug, false), $this->origins());
        foreach ($this->indexableBrands() as $slug) {
            $paths[] = route('frontend.landing.brand', $slug, false);
        }

        return $paths;
    }

    /** Viaturas em stock da marca (cartões), com só a foto de capa, mais recentes primeiro. */
    private function brandVehicles(string $slug, array $names): Collection
    {
        return Cache::remember(VehicleCache::key('landing_brand_'.$slug), $this->ttl(), function () use ($names) {
            return V3Vehicle::query()->with(self::COVER_PHOTO_RELATION)
                ->where('show_online', true)->where('status', 'em_stock')
                ->whereIn('brand', $names)
                ->whereNotNull('reference')->where('reference', '!=', '')
                ->orderBy('created_at', 'desc')->orderBy('id', 'desc')
                ->get()
                ->each(function ($vehicle) {
                    $cover = $vehicle->coverPhoto;
                    $vehicle->setRelation('photos', $cover ? collect([$cover]) : collect());
                });
        });
    }

    private function minStock(): int
    {
        return max(1, (int) config('seo_landings.brand_min_stock', 3));
    }

    private function ttl(): int
    {
        return (int) config('seo_landings.cache_ttl', 600);
    }
}
